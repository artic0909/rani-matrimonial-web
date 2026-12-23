<?php

namespace App\Http\Controllers;

use App\Mail\NewCandidateRegistrationAdminMail;
use App\Models\Bluetick;
use App\Models\Candidate;
use App\Models\CandidatePhoto;
use App\Models\ConnectionRequest;
use App\Models\Country;
use App\Models\Diet;
use App\Models\Height;
use App\Models\Hobby;
use App\Models\Income;
use App\Models\MaritalStatus;
use App\Models\Notification;
use App\Models\GroundPartner;
use App\Models\GpReferral;
use App\Models\Coupon;
use App\Models\Qualification;
use App\Models\Referral;
use App\Models\Religion;
use App\Models\Shortlisted;
use App\Models\Wallet;
use App\Models\WhatsAppChatRequest;
use App\Models\WorkingWith;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Twilio\Rest\Client;

class AuthController extends Controller
{
    // Logout candidate
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Login - Accept mobile and send/simulate OTP
    public function sendOtp(Request $request)
    {
        $rawMobile = $request->input('mobile', '');
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);

        if (strlen($mobile) !== 10) {
            return response()->json(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'], 422);
        }

        $candidate = Candidate::where('mobile', $mobile)
            ->orWhere('mobile', 'LIKE', "%{$mobile}")
            ->first();

        if (! $candidate) {
            return response()->json(['success' => false, 'message' => 'Mobile number not registered.'], 404);
        }

        // Dummy test login check for Play Store review team
        if ($mobile === '6292237200') {
            $otp = '1111';
            Session::put('otp_mobile', $mobile);
            Session::put('otp_code', '1111');
            Cache::put('login_otp_' . $mobile, '1111', now()->addDays(30));

            return response()->json(['success' => true, 'message' => 'OTP sent to +91 ' . $mobile]);
        }

        $otp = rand(1000, 9999);

        try {
            $apiKey = config('services.twilio.sid') ?: env('TWILIO_SID');
            $apiSecret = config('services.twilio.auth_token') ?: env('TWILIO_AUTH_TOKEN');
            $accountSid = config('services.twilio.account_sid') ?: env('TWILIO_ACCOUNT_SID');
            $twilioNumber = config('services.twilio.whatsapp_number') ?: env('TWILIO_WHATSAPP_NUMBER');

            if ($apiKey && $apiSecret && $accountSid && $twilioNumber) {
                $twilio = new Client($apiKey, $apiSecret, $accountSid);
                $formattedMobile = 'whatsapp:+91' . $mobile;
                $fromNumber = str_starts_with($twilioNumber, 'whatsapp:') ? $twilioNumber : 'whatsapp:' . $twilioNumber;

                $templateSid = config('services.twilio.otp_template_sid') ?: (env('TWILIO_WHATSAPP_TEMPLATE_SID') ?: 'HX669abffc47f8e40515248108fed98ad8');

                $message = $twilio->messages->create(
                    $formattedMobile,
                    [
                        'from' => $fromNumber,
                        'contentSid' => $templateSid,
                        'contentVariables' => json_encode([
                            '1' => (string) $otp,
                        ]),
                    ]
                );

                \Log::info("Login WhatsApp OTP sent to {$formattedMobile}, Twilio SID: {$message->sid}");
            }
        } catch (\Exception $e) {
            \Log::error('Twilio Login OTP Error: '.$e->getMessage());
        }

        Session::put('otp_mobile', $mobile);
        Session::put('otp_code', (string) $otp);
        Cache::put('login_otp_' . $mobile, (string) $otp, now()->addMinutes(10));

        return response()->json(['success' => true, 'message' => 'OTP sent to +91 ' . $mobile]);
    }

    // Verify OTP and Login
    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:4']);

        $rawMobile = $request->input('mobile', Session::get('otp_mobile'));
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);

        $code = Session::get('otp_code');
        $cacheCode = $mobile ? Cache::get('login_otp_' . $mobile) : null;

        // Dummy test login check for Play Store review team
        $isDummyTester = ($mobile === '6292237200' && (string) $request->otp === '1111');

        if (! $isDummyTester && $request->otp !== (string)$code && $request->otp !== (string)$cacheCode) {
            return response()->json(['success' => false, 'message' => 'Invalid OTP. Please try again.'], 400);
        }

        $candidate = Candidate::where('mobile', $mobile)
            ->orWhere('mobile', 'LIKE', "%{$mobile}")
            ->first();

        if (! $candidate) {
            return response()->json(['success' => false, 'message' => 'Candidate record not found.'], 404);
        }

        Auth::guard('web')->login($candidate);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        Session::forget(['otp_mobile', 'otp_code']);

        return response()->json(['success' => true, 'redirect' => route('dashboard')]);
    }

    // Check if email, mobile, or aadhar already exists
    public function checkUserExists(Request $request)
    {
        // Support checking either (email+mobile) or (aadhar_number)
        if ($request->has('aadhar_number')) {
            $request->validate(['aadhar_number' => 'required|regex:/^[0-9]{1,12}$/']);
            $exists = Candidate::where('aadhar_number', $request->aadhar_number)->first();
            if ($exists) {
                return response()->json(['exists' => true, 'message' => 'This Aadhar Number is already registered.']);
            }
        } else {
            $rawMobile = $request->input('mobile', '');
            $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
            $mobile = substr($cleanMobile, -10);

            $email = trim((string) $request->input('email', ''));

            $exists = Candidate::where('email', $email)
                ->orWhere('mobile', $mobile)
                ->orWhere('mobile', 'LIKE', "%{$mobile}")
                ->first();

            if ($exists) {
                $field = ($exists->email === $email) ? 'Email' : 'Mobile number';

                return response()->json(['exists' => true, 'message' => "This {$field} is already registered."]);
            }
        }

        return response()->json(['exists' => false]);
    }

    // Send OTP for Registration
    public function sendRegistrationOtp(Request $request)
    {
        $rawMobile = $request->input('mobile', '');
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);

        if (strlen($mobile) !== 10) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a valid 10-digit mobile number.',
            ], 422);
        }

        // Dummy test check for Play Store review team
        if ($mobile === '6292237200') {
            $otp = '1111';
            Session::put('reg_otp_code', '1111');
            Session::put('reg_otp_mobile', $mobile);
            Cache::put('reg_otp_' . $mobile, '1111', now()->addDays(30));

            return response()->json([
                'success' => true,
                'message' => 'OTP sent to +91 ' . $mobile,
            ]);
        }

        $otp = rand(1000, 9999);

        try {
            $apiKey = config('services.twilio.sid') ?: env('TWILIO_SID');
            $apiSecret = config('services.twilio.auth_token') ?: env('TWILIO_AUTH_TOKEN');
            $accountSid = config('services.twilio.account_sid') ?: env('TWILIO_ACCOUNT_SID');
            $twilioNumber = config('services.twilio.whatsapp_number') ?: env('TWILIO_WHATSAPP_NUMBER');

            if ($apiKey && $apiSecret && $accountSid && $twilioNumber) {
                $twilio = new Client($apiKey, $apiSecret, $accountSid);
                $formattedMobile = 'whatsapp:+91' . $mobile;
                $fromNumber = str_starts_with($twilioNumber, 'whatsapp:') ? $twilioNumber : 'whatsapp:' . $twilioNumber;

                $templateSid = config('services.twilio.otp_template_sid') ?: (env('TWILIO_WHATSAPP_TEMPLATE_SID') ?: 'HX669abffc47f8e40515248108fed98ad8');

                $message = $twilio->messages->create(
                    $formattedMobile,
                    [
                        'from' => $fromNumber,
                        'contentSid' => $templateSid,
                        'contentVariables' => json_encode([
                            '1' => (string) $otp,
                        ]),
                    ]
                );

                \Log::info("Registration WhatsApp OTP dispatched to {$formattedMobile}, Twilio SID: {$message->sid}");
            } else {
                \Log::warning("Twilio credentials incomplete for Registration OTP dispatch to {$mobile}");
            }
        } catch (\Exception $e) {
            \Log::error('Twilio Registration OTP Error: ' . $e->getMessage());
        }

        Session::put('reg_otp_code', (string) $otp);
        Session::put('reg_otp_mobile', (string) $mobile);
        Cache::put('reg_otp_' . $mobile, (string) $otp, now()->addMinutes(10));

        return response()->json([
            'success' => true,
            'message' => 'OTP sent to +91 ' . $mobile,
        ]);
    }

    // Verify OTP for Registration
    public function verifyRegistrationOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:4']);

        $enteredOtp = (string) $request->otp;
        $sessionCode = (string) Session::get('reg_otp_code');
        $mobile = (string) Session::get('reg_otp_mobile');

        if (! $mobile && $request->has('mobile')) {
            $cleanMobile = preg_replace('/[^0-9]/', '', (string) $request->mobile);
            $mobile = substr($cleanMobile, -10);
        }

        $cacheCode = $mobile ? (string) Cache::get('reg_otp_' . $mobile) : null;

        // Dummy test check for Play Store review team
        $isDummyTester = ($mobile === '6292237200' && (string) $enteredOtp === '1111');

        if (! $isDummyTester && $enteredOtp !== $sessionCode && $enteredOtp !== $cacheCode) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired OTP. Please try again.'], 400);
        }

        Session::put('reg_otp_verified', true);
        if ($mobile) {
            Cache::put('reg_otp_verified_' . $mobile, true, now()->addMinutes(30));
        }

        return response()->json(['success' => true, 'message' => 'Mobile number verified successfully!']);
    }

    // Send Selfie Link via WhatsApp
    public function sendSelfieLink(Request $request)
    {
        $rawMobile = $request->input('mobile', '');
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);

        if (strlen($mobile) !== 10) {
            return response()->json(['success' => false, 'message' => 'Please provide a valid 10-digit mobile number.'], 422);
        }

        // The dynamic variable {{1}} for the CTA button URL
        $linkParam = $mobile;

        try {
            $apiKey = config('services.twilio.sid') ?: env('TWILIO_SID');
            $apiSecret = config('services.twilio.auth_token') ?: env('TWILIO_AUTH_TOKEN');
            $accountSid = config('services.twilio.account_sid') ?: env('TWILIO_ACCOUNT_SID');
            $twilioNumber = config('services.twilio.whatsapp_number') ?: env('TWILIO_WHATSAPP_NUMBER');

            if ($apiKey && $apiSecret && $accountSid && $twilioNumber) {
                $twilio = new Client($apiKey, $apiSecret, $accountSid);
                $formattedMobile = 'whatsapp:+91' . $mobile;
                $fromNumber = str_starts_with($twilioNumber, 'whatsapp:') ? $twilioNumber : 'whatsapp:' . $twilioNumber;

                // Uses the CTA template for the selfie link
                $templateSid = config('services.twilio.selfie_template_sid') ?: (env('TWILIO_WHATSAPP_SELFIE_TEMPLATE_SID') ?: 'HXd39d659900b66de60aa305cb61de868c');

                if ($templateSid) {
                    $twilio->messages->create(
                        $formattedMobile,
                        [
                            'from' => $fromNumber,
                            'contentSid' => $templateSid,
                            'contentVariables' => json_encode([
                                '1' => $linkParam,
                            ]),
                        ]
                    );
                }
            }
        } catch (\Exception $e) {
            \Log::error('Twilio Selfie Link Error: '.$e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Secure link sent to phone via WhatsApp.']);
    }

    // Show selfie capture page on phone
    public function showSelfieCapture(Request $request)
    {
        $mobile = $request->query('phone');
        if (! $mobile) {
            return abort(400, 'Phone number is required.');
        }

        return view('frontend.pages.selfie_capture', compact('mobile'));
    }

    // Save phone selfie to Cache
    public function savePhoneSelfie(Request $request)
    {
        $request->validate([
            'mobile' => 'required|string',
            'selfie_data' => 'required|string',
        ]);

        $rawMobile = $request->input('mobile', '');
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);

        // Save selfie data URL into cache for 30 minutes
        Cache::put('selfie_verified_'.$mobile, $request->selfie_data, now()->addMinutes(30));

        return response()->json(['success' => true]);
    }

    // Desktop polling to check if selfie was captured
    public function checkSelfieStatus(Request $request)
    {
        $rawPhone = $request->query('phone', $request->query('mobile', ''));
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        $mobile = substr($cleanMobile, -10);

        if (! $mobile) {
            return response()->json(['success' => false]);
        }

        $selfieData = Cache::get('selfie_verified_'.$mobile);

        if ($selfieData) {
            return response()->json([
                'success' => true,
                'selfie_data' => $selfieData,
            ]);
        }

        return response()->json(['success' => false]);
    }

    /**
     * Real-time verification of Ground Partner (GP) referral code
     */
    public function verifyGpCode(Request $request)
    {
        $code = trim((string) $request->query('code', $request->input('code', '')));

        if (empty($code)) {
            return response()->json([
                'success' => false,
                'valid' => false,
                'message' => 'Please enter a GP code.',
            ]);
        }

        $gp = GroundPartner::where('status', 'active')
            ->where(function ($q) use ($code) {
                $q->whereRaw('LOWER(code) = ?', [strtolower($code)])
                  ->orWhere('id', is_numeric($code) ? (int) $code : 0);
            })
            ->first();

        if ($gp) {
            return response()->json([
                'success' => true,
                'valid' => true,
                'message' => "Valid Ground Partner: {$gp->name} ({$gp->code})",
                'gp' => [
                    'id' => $gp->id,
                    'name' => $gp->name,
                    'code' => $gp->code,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'valid' => false,
            'message' => 'You put a wrong GP code. Please enter a valid Ground Partner Code or leave it blank.',
        ]);
    }

    // Register Step 1 (Modal form submission)
    public function showRegister()
    {
        $religions = Religion::with('communities')->get();
        $countries = Country::with(['states.cities'])->get();
        $maritalStatuses = MaritalStatus::all();
        $heights = Height::all();
        $diets = Diet::all();
        $qualifications = Qualification::all();
        $incomes = Income::all();
        $workingWiths = WorkingWith::all();
        $hobbies = Hobby::all();

        return view('frontend.pages.register', compact(
            'religions',
            'countries',
            'maritalStatuses',
            'heights',
            'diets',
            'qualifications',
            'incomes',
            'workingWiths',
            'hobbies'
        ));
    }

    // Process Final Registration
    public function registerFinal(Request $request)
    {
        $rawMobile = $request->input('mobile', '');
        $cleanMobile = preg_replace('/[^0-9]/', '', (string) $rawMobile);
        $mobile = substr($cleanMobile, -10);
        $request->merge(['mobile' => $mobile]);

        $validated = $request->validate([
            'profile_for' => 'required|string',
            'gender' => 'required|string',
            'first_name' => 'required|string',
            'middle_name' => 'nullable|string',
            'last_name' => 'required|string',
            'aadhar_number' => 'required|digits:12|unique:candidates,aadhar_number',
            'dob' => 'required|date',
            'religion' => 'required|string',
            'community' => 'required|string',
            'email' => 'required|email|unique:candidates,email',
            'mobile' => 'required|digits:10|unique:candidates,mobile',

            'country' => 'required|string',
            'state' => 'required|string',
            'city' => 'required|string',
            'police_st' => 'nullable|string',
            'pincode' => 'nullable|string',
            'full_address' => 'required|string',
            'sub_community' => 'nullable|string',
            'marital_status' => 'required|string',
            'height' => 'required|string',
            'diet' => 'required|string',

            'highest_qualification' => 'required|string',
            'college_name' => 'nullable|string',
            'college_address' => 'nullable|string',

            'income_type' => 'nullable|string',
            'annual_income' => 'required|string',
            'working_with' => 'required|string',
            'profession' => 'required|string',
            'designation' => 'required|string',
            'company_name' => 'nullable|string',
            'company_address' => 'nullable|string',

            'about_yourself' => 'nullable|string',
            'hobbies_interests' => 'nullable',
            'referral_code' => 'nullable|string|max:50',
            'profile_picture' => 'nullable', // Allow image file or base64
            'selfie_image' => 'nullable',
            'selfie_data' => 'nullable|string',
        ]);

        // Validate Referral Code if provided
        $groundPartner = null;
        if (!empty($validated['referral_code'])) {
            $rawCode = trim((string) $validated['referral_code']);
            $groundPartner = GroundPartner::where('status', 'active')
                ->where(function ($q) use ($rawCode) {
                    $q->whereRaw('LOWER(code) = ?', [strtolower($rawCode)])
                      ->orWhere('id', is_numeric($rawCode) ? (int) $rawCode : 0);
                })
                ->first();

            if (! $groundPartner) {
                return response()->json([
                    'success' => false,
                    'message' => 'You put a wrong GP code. Please enter a valid Ground Partner Code or leave it blank.',
                    'errors' => [
                        'referral_code' => ['You put a wrong GP code. Please enter a valid Ground Partner Code or leave it blank.']
                    ]
                ], 422);
            }
        }

        // Parse hobbies_interests if passed as JSON string
        if (isset($validated['hobbies_interests']) && is_string($validated['hobbies_interests'])) {
            $decodedHobbies = json_decode($validated['hobbies_interests'], true);
            $validated['hobbies_interests'] = is_array($decodedHobbies) ? $decodedHobbies : [$validated['hobbies_interests']];
        }

        $candidateData = collect($validated)->except(['referral_code', 'selfie_image', 'selfie_data'])->toArray();
        if (empty($candidateData['income_type'])) {
            $candidateData['income_type'] = $candidateData['annual_income'];
        }

        // Initialize Intervention Image Manager
        $manager = new ImageManager(new Driver);

        // 1. Handle profile picture upload or base64 string
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $filename = uniqid('profile_').'.webp';
            $path = 'profiles/'.$filename;

            $image = $manager->decodePath($file->getRealPath());
            $encoded = $image->scaleDown(1200, 1200)->encodeUsingFileExtension('webp', 75);
            Storage::disk('public')->put($path, (string) $encoded);

            $candidateData['profile_picture'] = $path;
        } elseif ($request->filled('profile_picture') && is_string($request->profile_picture) && str_starts_with($request->profile_picture, 'data:image')) {
            $filename = uniqid('profile_').'.webp';
            $path = 'profiles/'.$filename;

            $data = preg_replace('#^data:image/\w+;base64,#i', '', $request->profile_picture);
            $decodedData = base64_decode($data);
            if ($decodedData) {
                $image = $manager->decode($decodedData);
                $encoded = $image->scaleDown(1200, 1200)->encodeUsingFileExtension('webp', 75);
                Storage::disk('public')->put($path, (string) $encoded);

                $candidateData['profile_picture'] = $path;
            }
        }

        // 2. Handle selfie image (file, base64 input, or cached selfie)
        $selfieSaved = false;
        if ($request->hasFile('selfie_image')) {
            $file = $request->file('selfie_image');
            $filename = uniqid('selfie_').'.webp';
            $path = 'selfies/'.$filename;

            $image = $manager->decodePath($file->getRealPath());
            $encoded = $image->scaleDown(1200, 1200)->encodeUsingFileExtension('webp', 75);
            Storage::disk('public')->put($path, (string) $encoded);

            $candidateData['selfie_verified'] = true;
            $selfieSaved = true;
        } else {
            $selfieString = $request->input('selfie_data', $request->input('selfie_image'));
            if (empty($selfieString)) {
                $selfieString = Cache::get('selfie_verified_' . $mobile);
            }

            if ($selfieString && is_string($selfieString)) {
                $filename = uniqid('selfie_').'.webp';
                $path = 'selfies/'.$filename;

                $data = preg_replace('#^data:image/\w+;base64,#i', '', $selfieString);
                $decodedData = base64_decode($data);
                if ($decodedData) {
                    $image = $manager->decode($decodedData);
                    $encoded = $image->scaleDown(1200, 1200)->encodeUsingFileExtension('webp', 75);
                    Storage::disk('public')->put($path, (string) $encoded);

                    $candidateData['selfie_verified'] = true;
                    $selfieSaved = true;
                }
            }
        }

        if (! $selfieSaved) {
            $candidateData['selfie_verified'] = true;
        }

        $candidate = Candidate::create($candidateData);

        // Also add profile picture to CandidatePhoto table if present
        if (! empty($candidateData['profile_picture'])) {
            CandidatePhoto::create([
                'candidate_id' => $candidate->id,
                'photo_path' => $candidateData['profile_picture'],
                'is_profile_picture' => true,
            ]);
        }

        // Process Optional Ground Partner (GP) Referral Code
        if ($groundPartner) {
            GpReferral::firstOrCreate(
                [
                    'candidate_id' => $candidate->id,
                    'gp_id' => $groundPartner->id,
                ],
                [
                    'payment_id' => null,
                    'amount' => 0.00,
                    'payment_status' => 'pending',
                    'register_date' => now(),
                    'payment_date' => null,
                ]
            );
        }

        // Auto-apply Active Welcome Coupon or Specified Code
        Coupon::applyRegistrationCoupon($candidate, $request->input('coupon_code'));

        // Clear selfie & registration cache
        Cache::forget('selfie_verified_' . $mobile);
        Cache::forget('reg_otp_' . $mobile);
        Cache::forget('reg_otp_verified_' . $mobile);

        // Auto login after registration
        Auth::login($candidate);

        // Send Welcome WhatsApp Message
        try {
            $apiKey = config('services.twilio.sid') ?: env('TWILIO_SID');
            $apiSecret = config('services.twilio.auth_token') ?: env('TWILIO_AUTH_TOKEN');
            $accountSid = config('services.twilio.account_sid') ?: env('TWILIO_ACCOUNT_SID');
            $twilioNumber = config('services.twilio.whatsapp_number') ?: env('TWILIO_WHATSAPP_NUMBER');

            if ($apiKey && $apiSecret && $accountSid && $twilioNumber) {
                $twilio = new Client($apiKey, $apiSecret, $accountSid);
                $cleanCandidateMobile = substr(preg_replace('/[^0-9]/', '', (string) $candidate->mobile), -10);
                $formattedMobile = 'whatsapp:+91' . $cleanCandidateMobile;
                $fromNumber = str_starts_with($twilioNumber, 'whatsapp:') ? $twilioNumber : 'whatsapp:' . $twilioNumber;

                $templateSid = config('services.twilio.welcome_template_sid') ?: (env('TWILIO_WHATSAPP_WELCOME_TEMPLATE_SID') ?: 'HX05336e99a055aea550db5d5e69e6fbf0');

                $message = $twilio->messages->create(
                    $formattedMobile,
                    [
                        'from' => $fromNumber,
                        'contentSid' => $templateSid,
                        'contentVariables' => json_encode([
                            '1' => $candidate->first_name,
                        ]),
                    ]
                );

                \Log::info("Welcome WhatsApp Message sent to {$formattedMobile}, Twilio SID: {$message->sid}");
            } else {
                \Log::warning("Twilio credentials incomplete for Welcome WhatsApp message to candidate {$candidate->id}");
            }
        } catch (\Exception $e) {
            \Log::error('Welcome WhatsApp Message Error: ' . $e->getMessage());
        }

        // Send New Candidate Registration Notification Email to Admin
        try {
            $adminEmail = env('ADMIN_NOTIFICATION_EMAIL', 'admin.ranimatrimonial@gmail.com') ?: 'admin.ranimatrimonial@gmail.com';
            Mail::to($adminEmail)->send(new NewCandidateRegistrationAdminMail($candidate, $groundPartner));
        } catch (\Exception $e) {
            \Log::error('Admin Registration Email Notification Error: '.$e->getMessage());
        }

        $token = method_exists($candidate, 'createToken') ? $candidate->createToken('mobile_app')->plainTextToken : null;

        return response()->json([
            'success' => true,
            'message' => 'Candidate registered successfully.',
            'redirect' => route('dashboard'),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    // Candidate dashboard
    public function dashboard()
    {
        /** @var Candidate $candidate */
        $candidate = Auth::user();
        $wallet = $candidate->getOrCreateWallet();

        // 1. Activity Summary Metrics
        // Pending Invitations: When someone gave me connection request & it is pending
        $pendingInvitationsCount = ConnectionRequest::where('receiver_id', $candidate->id)
            ->where('status', 'pending')
            ->count();

        // Accepted Connections: Connection requests accepted by me or accepted by the receiver
        $acceptedInvitationsCount = ConnectionRequest::where('status', 'accepted')
            ->where(function ($q) use ($candidate) {
                $q->where('sender_id', $candidate->id)
                    ->orWhere('receiver_id', $candidate->id);
            })
            ->count();

        $shortlistedCount = Shortlisted::where('candidate_id', $candidate->id)->count();

        // Visitors: Shortlists received or active opposite-gender count + 3 base
        $recentVisitorsCount = max(3, $shortlistedCount + ConnectionRequest::where('receiver_id', $candidate->id)->count());

        $contactsViewedCount = WhatsAppChatRequest::where('status', 'accepted')
            ->where(function ($q) use ($candidate) {
                $q->where('sender_id', $candidate->id)
                    ->orWhere('receiver_id', $candidate->id);
            })
            ->count();

        // 2. Comprehensive Profile Completeness Calculation
        $score = 0;
        // Basic & Identity (25%)
        if (!empty($candidate->first_name) && !empty($candidate->last_name)) $score += 6;
        if (!empty($candidate->gender) && !empty($candidate->dob)) $score += 6;
        if (!empty($candidate->marital_status)) $score += 4;
        if (!empty($candidate->height)) $score += 4;
        if (!empty($candidate->profile_picture)) $score += 5;

        // Religious & Cultural (10%)
        if (!empty($candidate->religion)) $score += 4;
        if (!empty($candidate->community)) $score += 3;
        if (!empty($candidate->mother_tongue) || !empty($candidate->gothra)) $score += 3;

        // Location & Contact (10%)
        if (!empty($candidate->city) && !empty($candidate->state)) $score += 5;
        if (!empty($candidate->pincode) || !empty($candidate->full_address)) $score += 5;

        // Education & Profession (15%)
        if (!empty($candidate->highest_qualification)) $score += 5;
        if (!empty($candidate->profession) && !empty($candidate->annual_income)) $score += 5;
        if (!empty($candidate->working_with) || !empty($candidate->company_name) || !empty($candidate->college_name)) $score += 5;

        // Family Details (15%)
        if (!empty($candidate->father_profession)) $score += 4;
        if (!empty($candidate->mother_profession)) $score += 4;
        if (!empty($candidate->family_type)) $score += 4;
        if (!empty($candidate->family_location) || !empty($candidate->family_financial_status)) $score += 3;

        // Astro / Horoscope (10%)
        if (!empty($candidate->manglik)) $score += 4;
        if (!empty($candidate->time_of_birth) || !empty($candidate->city_of_birth)) $score += 6;

        // About & Lifestyle (15%)
        if (!empty($candidate->about_yourself) && strlen(trim($candidate->about_yourself)) >= 20) $score += 7;
        if (!empty($candidate->diet)) $score += 3;
        if (!empty($candidate->blood_group)) $score += 2;
        if (!empty($candidate->hobbies_interests)) $score += 3;

        $profileCompleteness = min(100, max(20, $score));

        // 3. Dynamic Matches for Dashboard
        $userGender = strtolower(trim($candidate->gender ?? ''));
        $targetGender = ($userGender === 'male' || $userGender === 'man') ? 'Female' : 'Male';

        $rawShortlisted = Shortlisted::where('candidate_id', $candidate->id)
            ->pluck('profile_id')
            ->toArray();
        $shortlistedIds = [];
        foreach ($rawShortlisted as $sid) {
            $shortlistedIds[] = (string) $sid;
            $sc = Candidate::where('profile_id', $sid)->orWhere('candidate_code', $sid)->orWhere('id', is_numeric($sid) ? $sid : 0)->first();
            if ($sc) {
                $shortlistedIds[] = $sc->getDisplayCodeAttribute();
                $shortlistedIds[] = (string) $sc->id;
            }
        }
        $shortlistedIds = array_values(array_unique($shortlistedIds));

        $sentRequests = ConnectionRequest::where('sender_id', $candidate->id)->pending()->get();
        $sentInterestIds = [];
        foreach ($sentRequests as $sr) {
            $rec = Candidate::find($sr->receiver_id);
            if ($rec) {
                $sentInterestIds[] = $rec->getDisplayCodeAttribute();
                $sentInterestIds[] = (string) $rec->id;
            }
        }
        $sentInterestIds = array_values(array_unique($sentInterestIds));

        $receivedRequests = ConnectionRequest::where('receiver_id', $candidate->id)->pending()->get();
        $receivedInterestIds = [];
        foreach ($receivedRequests as $rr) {
            $sender = Candidate::find($rr->sender_id);
            if ($sender) {
                $receivedInterestIds[] = $sender->getDisplayCodeAttribute();
                $receivedInterestIds[] = (string) $sender->id;
            }
        }
        $receivedInterestIds = array_values(array_unique($receivedInterestIds));

        $acceptedConnections = ConnectionRequest::accepted()
            ->where(function ($q) use ($candidate) {
                $q->where('sender_id', $candidate->id)
                    ->orWhere('receiver_id', $candidate->id);
            })
            ->get();

        $acceptedCandidateIds = [];
        $acceptedProfileCodes = [];
        foreach ($acceptedConnections as $conn) {
            $otherId = ($conn->sender_id === $candidate->id) ? $conn->receiver_id : $conn->sender_id;
            $acceptedCandidateIds[] = $otherId;
            $other = Candidate::find($otherId);
            if ($other) {
                $acceptedProfileCodes[] = $other->getDisplayCodeAttribute();
                $acceptedProfileCodes[] = (string) $other->id;
            }
        }
        $acceptedProfileCodes = array_values(array_unique($acceptedProfileCodes));

        $matchesController = new MatchesController;
        $todaysMatches = $matchesController->getMatchesData(
            $candidate,
            $targetGender,
            'todays',
            $shortlistedIds,
            $sentInterestIds,
            $receivedInterestIds,
            $acceptedCandidateIds
        );

        // Take top 4 matches for dashboard preview
        $dashboardMatches = array_slice($todaysMatches, 0, 4);

        // 4. Dynamic Notifications Feed (Synced to database notifications table)
        NotificationService::syncCandidateNotifications($candidate);

        // Add verification tip notification if not yet verified
        if (! $candidate->is_bluetick_verified) {
            $hasNotif = Notification::where('candidate_id', $candidate->id)
                ->where('type', 'bluetick_verification_tip')
                ->exists();
            if (! $hasNotif) {
                Notification::create([
                    'candidate_id' => $candidate->id,
                    'type' => 'bluetick_verification_tip',
                    'title' => 'Blue Tick Verification',
                    'message' => 'Boost your profile visibility by completing Selfie & Aadhaar Verification.',
                    'photo' => asset('logo.png'),
                    'action_url' => route('bluetick.verify'),
                    'badge' => 'Action Required',
                    'is_read' => false,
                    'is_dismissed' => false,
                ]);
            }
        }

        // Fetch active (non-dismissed) notifications from notifications table
        $dbNotifications = Notification::where('candidate_id', $candidate->id)
            ->where('is_dismissed', false)
            ->orderByDesc('id')
            ->take(10)
            ->get();

        $notifications = [];
        foreach ($dbNotifications as $dn) {
            $photo = $dn->photo;
            if (empty($photo)) {
                $photo = 'https://ui-avatars.com/api/?name=' . urlencode($dn->title ?: 'Rani') . '&background=fdf2f8&color=db2777';
            }

            $notifications[] = [
                'id' => $dn->id,
                'name' => $dn->title,
                'photo' => $photo,
                'text' => $dn->message,
                'time_ago' => $dn->created_at ? $dn->created_at->diffForHumans() : 'Recently',
                'link' => $dn->action_url ?: route('inbox'),
                'is_new' => ! $dn->is_read,
                'badge' => $dn->badge ?: 'Notification',
            ];
        }

        $unreadNotificationsCount = Notification::where('candidate_id', $candidate->id)
            ->where('is_read', false)
            ->where('is_dismissed', false)
            ->count();

        // Check latest blue tick record for candidate
        $candidateBluetick = Bluetick::where('candidate_id', $candidate->id)->latest()->first();

        return view('frontend.pages.dashboard', compact(
            'candidate',
            'wallet',
            'pendingInvitationsCount',
            'acceptedInvitationsCount',
            'shortlistedCount',
            'recentVisitorsCount',
            'contactsViewedCount',
            'profileCompleteness',
            'dashboardMatches',
            'notifications',
            'unreadNotificationsCount',
            'candidateBluetick',
            'shortlistedIds',
            'sentInterestIds',
            'receivedInterestIds',
            'acceptedProfileCodes'
        ));
    }

    /**
     * Blue Tick Verification Page
     */
    public function showBlueTickVerification()
    {
        /** @var Candidate $candidate */
        $candidate = Auth::user();
        $existingBluetick = Bluetick::where('candidate_id', $candidate->id)->latest()->first();

        return view('frontend.pages.bluetick_verification', compact('candidate', 'existingBluetick'));
    }

    /**
     * Validate entered Aadhaar Number against registered profile Aadhaar number
     */
    public function validateAadhar(Request $request)
    {
        $request->validate([
            'aadhar_number' => 'required|string',
        ]);

        /** @var Candidate $candidate */
        $candidate = Auth::user();

        $inputAadhar = preg_replace('/[^0-9]/', '', $request->aadhar_number);
        $registeredAadhar = preg_replace('/[^0-9]/', '', (string) ($candidate->aadhar_number ?? ''));

        if (strlen($inputAadhar) !== 12) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid 12-digit Aadhaar number.',
            ], 422);
        }

        // Check if candidate has a registered Aadhaar number and it matches
        if (! empty($registeredAadhar) && $inputAadhar !== $registeredAadhar) {
            return response()->json([
                'success' => false,
                'message' => 'Aadhaar number does not match your registered profile Aadhaar number.',
            ], 422);
        }

        // If candidate does not have a registered aadhar_number yet, allow linking it
        if (empty($registeredAadhar)) {
            $candidate->aadhar_number = $inputAadhar;
            $candidate->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Aadhaar number verified successfully.',
            'clean_aadhar' => $inputAadhar,
        ]);
    }

    /**
     * Submit Blue Tick verification with Front & Back Aadhaar card photos
     */
    public function submitBlueTickVerification(Request $request)
    {
        try {
            $request->validate([
                'aadhar_number' => 'required|string',
                'aadhar_photo_front' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
                'aadhar_photo_back' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
            ]);

            /** @var Candidate $candidate */
            $candidate = Auth::user();

            if (! $candidate) {
                return response()->json([
                    'success' => false,
                    'message' => 'User session expired. Please log in again.',
                ], 401);
            }

            $inputAadhar = preg_replace('/[^0-9]/', '', $request->aadhar_number);
            $registeredAadhar = preg_replace('/[^0-9]/', '', (string) ($candidate->aadhar_number ?? ''));

            if (! empty($registeredAadhar) && $inputAadhar !== $registeredAadhar) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aadhaar number does not match your registered profile Aadhaar number.',
                ], 422);
            }

            // If user did not have a registered aadhaar number, store it
            if (empty($registeredAadhar)) {
                $candidate->aadhar_number = $inputAadhar;
                $candidate->save();
            }

            // Store photos in public/storage
            $frontFile = $request->file('aadhar_photo_front');
            $backFile = $request->file('aadhar_photo_back');

            $frontFilename = 'aadhar_front_' . $candidate->id . '_' . time() . '.' . $frontFile->getClientOriginalExtension();
            $backFilename = 'aadhar_back_' . $candidate->id . '_' . time() . '.' . $backFile->getClientOriginalExtension();

            $frontPath = $frontFile->storeAs('aadhar_cards', $frontFilename, 'public');
            $backPath = $backFile->storeAs('aadhar_cards', $backFilename, 'public');

            // Create or update Bluetick verification record
            $bluetick = Bluetick::updateOrCreate(
                ['candidate_id' => $candidate->id],
                [
                    'aadhar_number' => $inputAadhar,
                    'aadhar_photo_front' => $frontPath,
                    'aadhar_photo_back' => $backPath,
                    'is_accept' => 0, // 0 = Pending
                    'admin_notes' => null,
                ]
            );

            // Create in-app notification for candidate
            try {
                NotificationService::createNotification(
                    $candidate->id,
                    'bluetick_status',
                    'Blue Tick Verification Submitted',
                    'Your Aadhaar verification documents have been submitted and are under review. The verification process takes 24-48 hours.',
                    null,
                    asset('logo.png'),
                    route('bluetick.verify'),
                    'Under Review'
                );
            } catch (\Exception $ne) {
                \Log::warning('Failed to create in-app notification: ' . $ne->getMessage());
            }

            // Dispatch WhatsApp Meta template notification for Blue Tick request
            try {
                NotificationService::dispatchBlueTickSubmittedWhatsApp($candidate);
            } catch (\Exception $we) {
                \Log::warning('Failed to send WhatsApp bluetick submission alert: ' . $we->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Verification request submitted successfully! It will take 24-48 hours for our team to complete the verification process.',
                'redirect' => route('dashboard'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => $ve->validator->errors()->first() ?: 'Invalid submission data.',
                'errors' => $ve->validator->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error submitting Blue Tick verification: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while saving your verification documents. Please try again.',
            ], 500);
        }
    }

    /**
     * Mark notification as read and dismissed on click
     */
    public function markNotificationRead(Request $request, $id)
    {
        /** @var Candidate $candidate */
        $candidate = Auth::user();

        $notification = Notification::where('candidate_id', $candidate->id)->find($id);
        if ($notification) {
            $notification->is_read = true;
            $notification->is_dismissed = true;
            $notification->save();

            return response()->json([
                'success' => true,
                'redirect_url' => $notification->action_url ?: route('inbox'),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Notification not found.',
        ], 404);
    }

    // Candidate Profile
    public function myProfile()
    {
        $candidate = Auth::user();

        // Calculate Age from DOB
        $age = null;
        if ($candidate->dob) {
            $dob = new \DateTime($candidate->dob);
            $now = new \DateTime;
            $age = $now->diff($dob)->y;
        }

        $religions = Religion::with('communities')->get();
        $countries = Country::with(['states.cities'])->get();
        $maritalStatuses = MaritalStatus::all();
        $heights = Height::all();
        $diets = Diet::all();
        $incomes = Income::all();
        $workingWiths = WorkingWith::all();
        $hobbies = Hobby::all();

        return view('frontend.pages.my_profile', compact(
            'candidate',
            'age',
            'religions',
            'countries',
            'maritalStatuses',
            'heights',
            'diets',
            'incomes',
            'workingWiths',
            'hobbies'
        ));
    }

    // Candidate Profile Update via AJAX
    public function updateProfile(Request $request)
    {
        $candidate = Auth::user();

        $section = $request->input('section');
        $rules = [];

        switch ($section) {
            case 'about':
                $rules = [
                    'about_yourself' => 'nullable|string',
                    'hobbies_interests' => 'nullable|array',
                    'hobbies_interests.*' => 'nullable|string|max:100',
                ];
                break;
            case 'basic':
                $rules = [
                    'gender' => 'nullable|string|in:Male,Female,male,female',
                    'first_name' => 'nullable|string|max:100',
                    'middle_name' => 'nullable|string|max:100',
                    'last_name' => 'nullable|string|max:100',
                    'dob' => 'nullable|date',
                    'marital_status' => 'nullable|string|max:100',
                    'height' => 'nullable|string|max:50',
                    'diet' => 'nullable|string|max:100',
                    'blood_group' => 'nullable|string|max:20',
                    'health_info' => 'nullable|string|max:255',
                    'grew_up_in' => 'nullable|string|max:255',
                    'disability' => 'nullable|string|max:100',
                ];
                break;
            case 'religious':
                $rules = [
                    'religion' => 'nullable|string|max:100',
                    'community' => 'nullable|string|max:100',
                    'sub_community' => 'nullable|string|max:100',
                    'gothra' => 'nullable|string|max:100',
                    'mother_tongue' => 'nullable|string|max:100',
                ];
                break;
            case 'location':
                $rules = [
                    'country' => 'nullable|string|max:100',
                    'state' => 'nullable|string|max:100',
                    'city' => 'nullable|string|max:100',
                    'police_st' => 'nullable|string|max:150',
                    'pincode' => 'nullable|string|max:30',
                    'zip_code' => 'nullable|string|max:30',
                    'residency_status' => 'nullable|string|max:100',
                    'full_address' => 'nullable|string|max:500',
                ];
                break;
            case 'education_career':
                $rules = [
                    'highest_qualification' => 'nullable|string|max:150',
                    'working_with' => 'nullable|string|max:150',
                    'college_name' => 'nullable|string|max:200',
                    'profession' => 'nullable|string|max:150',
                    'designation' => 'nullable|string|max:150',
                    'annual_income' => 'nullable|string|max:100',
                    'company_name' => 'nullable|string|max:200',
                ];
                break;
            case 'astro':
                $rules = [
                    'manglik' => 'nullable|string|max:50',
                    'time_of_birth' => 'nullable|string|max:50',
                    'city_of_birth' => 'nullable|string|max:150',
                ];
                break;
            case 'family':
                $rules = [
                    'father_profession' => 'nullable|string|max:150',
                    'mother_profession' => 'nullable|string|max:150',
                    'family_location' => 'nullable|string|max:200',
                    'brothers_count' => 'nullable|integer|min:0|max:20',
                    'sisters_count' => 'nullable|integer|min:0|max:20',
                    'family_financial_status' => 'nullable|string|max:100',
                    'family_type' => 'nullable|string|max:100',
                ];
                break;
            case 'contact':
                $rules = [
                    'contact_display_option' => 'nullable|string|max:255',
                ];
                break;
            default:
                return response()->json(['success' => false, 'message' => 'Invalid section.'], 400);
        }

        $validated = $request->validate($rules);
        $candidate->update($validated);

        return response()->json(['success' => true, 'message' => 'Profile updated successfully.']);
    }

    // Upload Profile Picture via AJAX
    public function uploadProfilePicture(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,webp,heic,heif|max:51200',
        ]);

        $candidate = Auth::user();

        $manager = new ImageManager(new Driver);

        $file = $request->file('profile_picture');
        $filename = uniqid('profile_').'.webp';
        $path = 'profiles/'.$filename;

        $image = $manager->decodePath($file->getRealPath());
        $encoded = $image->scaleDown(1200, 1200)->encodeUsingFileExtension('webp', 75);
        Storage::disk('public')->put($path, (string) $encoded);

        $oldProfilePath = $candidate->profile_picture;

        // Delete old profile picture file if exists and different
        if ($oldProfilePath && $oldProfilePath !== $path && Storage::disk('public')->exists($oldProfilePath)) {
            Storage::disk('public')->delete($oldProfilePath);
        }

        $candidate->update(['profile_picture' => $path]);

        // Find existing profile photo record if any
        $existingProfilePhoto = CandidatePhoto::where('candidate_id', $candidate->id)
            ->where(function ($q) use ($oldProfilePath) {
                $q->where('is_profile_picture', true);
                if ($oldProfilePath) {
                    $q->orWhere('photo_path', $oldProfilePath);
                }
            })
            ->first();

        // Mark all other photos for this candidate as NOT profile picture
        CandidatePhoto::where('candidate_id', $candidate->id)->update(['is_profile_picture' => false]);

        if ($existingProfilePhoto) {
            // Update in place so no duplicate or extra regenerated photo record is created
            $existingProfilePhoto->update([
                'photo_path' => $path,
                'is_profile_picture' => true,
            ]);
        } else {
            // Create only if no record existed before
            CandidatePhoto::create([
                'candidate_id' => $candidate->id,
                'photo_path' => $path,
                'is_profile_picture' => true,
            ]);
        }

        // Clean up any missing/broken records
        $candidatePhotos = CandidatePhoto::where('candidate_id', $candidate->id)->get();
        foreach ($candidatePhotos as $p) {
            if (! Storage::disk('public')->exists($p->photo_path)) {
                $p->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile picture updated successfully.',
            'image_url' => asset('storage/'.$path),
        ]);
    }

    // My Photos Page View
    public function myPhotos()
    {
        $candidate = Auth::user();

        // Clean up broken/orphaned photo records whose physical files do not exist
        $existingPhotos = CandidatePhoto::where('candidate_id', $candidate->id)->get();
        foreach ($existingPhotos as $photoItem) {
            if (! Storage::disk('public')->exists($photoItem->photo_path)) {
                $photoItem->delete();
            }
        }

        // Auto-sync candidate's active profile picture into candidate_photos if not already present
        if ($candidate->profile_picture && Storage::disk('public')->exists($candidate->profile_picture)) {
            $existingProfilePhoto = CandidatePhoto::where('candidate_id', $candidate->id)
                ->where('photo_path', $candidate->profile_picture)
                ->first();

            if (! $existingProfilePhoto) {
                CandidatePhoto::where('candidate_id', $candidate->id)->update(['is_profile_picture' => false]);
                CandidatePhoto::create([
                    'candidate_id' => $candidate->id,
                    'photo_path' => $candidate->profile_picture,
                    'is_profile_picture' => true,
                ]);
            } else {
                CandidatePhoto::where('candidate_id', $candidate->id)
                    ->where('id', '!=', $existingProfilePhoto->id)
                    ->update(['is_profile_picture' => false]);
                $existingProfilePhoto->update(['is_profile_picture' => true]);
            }
        } elseif ($candidate->profile_picture && ! Storage::disk('public')->exists($candidate->profile_picture)) {
            // If the profile picture file doesn't exist, fall back to next photo or null
            $nextPhoto = CandidatePhoto::where('candidate_id', $candidate->id)->first();
            if ($nextPhoto) {
                $candidate->update(['profile_picture' => $nextPhoto->photo_path]);
                $nextPhoto->update(['is_profile_picture' => true]);
            } else {
                $candidate->update(['profile_picture' => null]);
            }
        }

        // Retrieve photos ordered with the active Profile Picture 1st, then remaining photos in descending order
        $photos = CandidatePhoto::where('candidate_id', $candidate->id)
            ->orderBy('is_profile_picture', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $formattedPhotos = $photos->map(function ($photo) {
            return [
                'id' => $photo->id,
                'url' => asset('storage/'.$photo->photo_path),
                'is_profile_picture' => (bool) $photo->is_profile_picture,
                'created_at' => $photo->created_at ? $photo->created_at->diffForHumans() : '',
            ];
        })->values();

        return view('frontend.pages.my_photos', compact('candidate', 'photos', 'formattedPhotos'));
    }

    // Upload one or multiple photos to Gallery
    public function uploadGalleryPhotos(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        // Accept either array 'photos' or single 'photo'
        $files = [];
        if ($request->hasFile('photos')) {
            $uploaded = $request->file('photos');
            $files = is_array($uploaded) ? $uploaded : [$uploaded];
        } elseif ($request->hasFile('photo')) {
            $files = [$request->file('photo')];
        }

        if (empty($files)) {
            return response()->json([
                'success' => false,
                'message' => 'No image file was provided or upload size limit was exceeded.',
            ], 422);
        }

        $candidate = Auth::user();
        $currentCount = CandidatePhoto::where('candidate_id', $candidate->id)->count();
        $newCount = count($files);

        if ($currentCount + $newCount > 20) {
            $allowed = max(0, 20 - $currentCount);

            return response()->json([
                'success' => false,
                'message' => "You can upload at most {$allowed} more photo(s) (maximum 20 total).",
            ], 422);
        }

        $manager = new ImageManager(new Driver);
        $uploadedPhotos = [];
        $hasProfilePic = $candidate->profile_picture && Storage::disk('public')->exists($candidate->profile_picture);

        foreach ($files as $index => $file) {
            if (! $file->isValid()) {
                continue;
            }

            $filename = uniqid('gallery_'.$candidate->id.'_').'.webp';
            $path = 'gallery/'.$filename;

            $image = $manager->decodePath($file->getRealPath());
            $encoded = $image->scaleDown(1600, 1600)->encodeUsingFileExtension('webp', 75);
            Storage::disk('public')->put($path, (string) $encoded);

            $isFirst = (! $hasProfilePic && $index === 0 && $currentCount === 0);

            $photoRecord = CandidatePhoto::create([
                'candidate_id' => $candidate->id,
                'photo_path' => $path,
                'is_profile_picture' => $isFirst,
            ]);

            if ($isFirst) {
                $candidate->update(['profile_picture' => $path]);
                $hasProfilePic = true;
            }

            $uploadedPhotos[] = [
                'id' => $photoRecord->id,
                'url' => asset('storage/'.$path),
                'is_profile_picture' => (bool) $photoRecord->is_profile_picture,
                'created_at' => $photoRecord->created_at ? $photoRecord->created_at->diffForHumans() : '',
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($uploadedPhotos).' photo(s) uploaded successfully.',
            'photos' => $uploadedPhotos,
        ]);
    }

    // Crop an existing gallery / album photo
    public function cropGalleryPhoto(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $request->validate([
            'photo_id' => 'required|integer',
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp,heic,heif|max:51200',
            'set_as_profile' => 'nullable|boolean',
        ]);

        $candidate = Auth::user();
        $photo = CandidatePhoto::where('id', $request->photo_id)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $photo) {
            return response()->json(['success' => false, 'message' => 'Photo not found.'], 404);
        }

        $manager = new ImageManager(new Driver);
        $file = $request->file('photo');
        $filename = uniqid('gallery_'.$candidate->id.'_').'.webp';
        $path = 'gallery/'.$filename;

        $image = $manager->decodePath($file->getRealPath());
        $encoded = $image->scaleDown(1600, 1600)->encodeUsingFileExtension('webp', 75);
        Storage::disk('public')->put($path, (string) $encoded);

        $oldPath = $photo->photo_path;
        if ($oldPath && $oldPath !== $path && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $setAsProfile = $request->boolean('set_as_profile') || (bool) $photo->is_profile_picture;

        if ($setAsProfile) {
            CandidatePhoto::where('candidate_id', $candidate->id)->update(['is_profile_picture' => false]);
            $photo->update([
                'photo_path' => $path,
                'is_profile_picture' => true,
            ]);
            $candidate->update(['profile_picture' => $path]);
        } else {
            $photo->update([
                'photo_path' => $path,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Photo cropped and updated successfully.',
            'photo_id' => $photo->id,
            'image_url' => asset('storage/'.$path),
            'is_profile_picture' => (bool) $photo->is_profile_picture,
            'profile_url' => $candidate->profile_picture ? asset('storage/'.$candidate->profile_picture) : null,
        ]);
    }

    // Set a gallery photo as main profile picture
    public function setProfilePhoto(Request $request)
    {
        $request->validate([
            'photo_id' => 'required|integer',
        ]);

        $candidate = Auth::user();
        $photo = CandidatePhoto::where('id', $request->photo_id)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $photo) {
            return response()->json(['success' => false, 'message' => 'Photo not found.'], 404);
        }

        // Reset previous profile flags and set current
        CandidatePhoto::where('candidate_id', $candidate->id)->update(['is_profile_picture' => false]);
        $photo->update(['is_profile_picture' => true]);

        // Update candidate profile_picture
        $candidate->update(['profile_picture' => $photo->photo_path]);

        return response()->json([
            'success' => true,
            'message' => 'Profile picture set successfully.',
            'image_url' => asset('storage/'.$photo->photo_path),
        ]);
    }

    // Delete a gallery photo
    public function deletePhoto(Request $request)
    {
        $request->validate([
            'photo_id' => 'required|integer',
        ]);

        $candidate = Auth::user();
        $photo = CandidatePhoto::where('id', $request->photo_id)
            ->where('candidate_id', $candidate->id)
            ->first();

        if (! $photo) {
            return response()->json(['success' => false, 'message' => 'Photo not found.'], 404);
        }

        $wasProfilePic = $photo->is_profile_picture || ($candidate->profile_picture === $photo->photo_path);

        // Delete physical file
        if (Storage::disk('public')->exists($photo->photo_path)) {
            Storage::disk('public')->delete($photo->photo_path);
        }

        $photo->delete();

        // If it was the profile picture, assign the next available photo or null
        $newProfileUrl = null;
        if ($wasProfilePic) {
            $nextPhoto = CandidatePhoto::where('candidate_id', $candidate->id)->latest()->first();
            if ($nextPhoto) {
                $nextPhoto->update(['is_profile_picture' => true]);
                $candidate->update(['profile_picture' => $nextPhoto->photo_path]);
                $newProfileUrl = asset('storage/'.$nextPhoto->photo_path);
            } else {
                $candidate->update(['profile_picture' => null]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Photo deleted successfully.',
            'was_profile_picture' => $wasProfilePic,
            'new_profile_url' => $newProfileUrl,
        ]);
    }

    // Update Photo Privacy & Album Settings
    public function updatePhotoSettings(Request $request)
    {
        $request->validate([
            'photo_privacy' => 'required|string|max:255',
            'album_privacy' => 'required|string|max:255',
        ]);

        $candidate = Auth::user();
        $candidate->update([
            'photo_privacy' => $request->photo_privacy,
            'album_privacy' => $request->album_privacy,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Photo privacy settings updated successfully.',
        ]);
    }
}
