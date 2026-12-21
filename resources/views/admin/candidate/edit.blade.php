@extends('admin.layouts.app')

@section('title', 'Edit Candidate - ' . ($candidate->first_name ?? '') . ' ' . ($candidate->last_name ?? '') . ' - Rani Matrimonial')

@section('content')
@php
    $latestBluetick = $candidate->bluetick ?? $candidate->blueticks->first();
    $currentAadhar = old('aadhar_number', $latestBluetick->aadhar_number ?? $candidate->aadhar_number);
    $currentHobbies = old('hobbies_interests', is_array($candidate->hobbies_interests) ? $candidate->hobbies_interests : []);
    $displayCode = $candidate->candidate_code ?? $candidate->profile_id ?? ('RM' . str_pad($candidate->id, 5, '0', STR_PAD_LEFT));
@endphp

<div class="container-fluid p-0">

    <!-- START: Page Header Banner -->
    <div class="page-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h1 class="page-title mb-0">Edit Candidate Profile</h1>
                <span class="badge bg-light text-dark border font-monospace px-2.5 py-1">{{ $displayCode }}</span>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted-green">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.candidates.index') }}" class="text-decoration-none text-muted-green">Candidates</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.candidates.show', $candidate->id) }}" class="text-decoration-none text-muted-green">{{ $candidate->first_name }} {{ $candidate->last_name }}</a></li>
                    <li class="breadcrumb-item active text-main" aria-current="page">Edit</li>
                </ol>
            </nav>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.candidates.show', $candidate->id) }}" class="btn-custom btn-custom-light btn-custom-sm">
                <i class="bi bi-arrow-left"></i>
                <span>Back to Details</span>
            </a>
            <a href="{{ route('admin.candidates.index') }}" class="btn-custom btn-custom-light btn-custom-sm">
                <i class="bi bi-people"></i>
                <span>Candidates List</span>
            </a>
        </div>
    </div>
    <!-- END: Page Header Banner -->

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
            <div class="d-flex align-items-center gap-2 fw-bold mb-1">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.candidates.update', $candidate->id) }}" method="POST" enctype="multipart/form-data" id="editCandidateForm">
        @csrf
        @method('PUT')

        <!-- Quick Section Jump Pills -->
        <div class="card border-0 shadow-xs rounded-4 mb-4 bg-white">
            <div class="card-body py-2.5 px-3 d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-bold text-muted me-1"><i class="bi bi-bookmark-star me-1"></i>Sections:</span>
                <a href="#sec-account" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Account & Photo</a>
                <a href="#sec-basic" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Basic & Lifestyle</a>
                <a href="#sec-religion" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Religion & Astro</a>
                <a href="#sec-location" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Location & Contact</a>
                <a href="#sec-education" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Education & Career</a>
                <a href="#sec-family" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Family Details</a>
                <a href="#sec-preferences" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Partner Preferences</a>
                <a href="#sec-aadhaar" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"><i class="bi bi-patch-check me-1"></i>Aadhaar & KYC</a>
                <a href="#sec-privacy" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Privacy Settings</a>
            </div>
        </div>

        <div class="row g-4">

            <!-- ========================================================
                 SECTION 1: ACCOUNT, IDENTITY & PROFILE PHOTO
                 ======================================================== -->
            <div class="col-12" id="sec-account">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-person-badge-fill fs-5" style="color: var(--brand-forest-medium);"></i>
                            <h5 class="fw-bold mb-0 text-main">1. Account, Identity & Profile Photo</h5>
                        </div>
                        <span class="badge bg-light text-dark border font-monospace">ID: #{{ $candidate->id }}</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4 align-items-start">
                            <!-- Profile Photo Upload -->
                            <div class="col-12 col-md-3 text-center">
                                <div class="p-3 border rounded-4 bg-light">
                                    <img src="{{ $candidate->avatar_url }}"
                                         id="previewProfilePhoto"
                                         alt="Profile Picture"
                                         class="rounded-circle object-fit-cover shadow-sm border border-3 border-white mb-3"
                                         style="width: 130px; height: 130px;">
                                    <label class="form-label d-block small fw-bold text-main mb-1">Change Profile Picture</label>
                                    <input type="file" name="profile_picture" id="inputProfilePhoto" class="form-control form-control-sm" accept="image/*">
                                    <small class="text-muted d-block mt-1" style="font-size: 11px;">JPG, PNG, WEBP (Max 10MB)</small>
                                </div>
                            </div>

                            <!-- Core Identity Fields -->
                            <div class="col-12 col-md-9">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label small fw-semibold">Candidate Code / Profile ID</label>
                                        <input type="text" name="candidate_code" class="form-control font-monospace" value="{{ old('candidate_code', $candidate->candidate_code ?? $candidate->profile_id) }}">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label small fw-semibold">Profile Created For</label>
                                        @php $profileFor = old('profile_for', $candidate->profile_for); @endphp
                                        <select name="profile_for" class="form-select">
                                            <option value="">-- Select --</option>
                                            @foreach(['Self', 'Son', 'Daughter', 'Brother', 'Sister', 'Friend', 'Relative'] as $opt)
                                                <option value="{{ $opt }}" {{ strtolower($profileFor ?? '') === strtolower($opt) ? 'selected' : '' }}>{{ $opt }}</option>
                                            @endforeach
                                            @if($profileFor && !in_array(strtolower($profileFor), ['self', 'son', 'daughter', 'brother', 'sister', 'friend', 'relative']))
                                                <option value="{{ $profileFor }}" selected>{{ $profileFor }}</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label small fw-semibold">Gender <span class="text-danger">*</span></label>
                                        @php $genderVal = old('gender', $candidate->gender); @endphp
                                        <select name="gender" class="form-select" required>
                                            <option value="Male" {{ strtolower($genderVal ?? '') === 'male' ? 'selected' : '' }}>Male</option>
                                            <option value="Female" {{ strtolower($genderVal ?? '') === 'female' ? 'selected' : '' }}>Female</option>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">First Name <span class="text-danger">*</span></label>
                                        <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $candidate->first_name) }}" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Middle Name</label>
                                        <input type="text" name="middle_name" class="form-control" value="{{ old('middle_name', $candidate->middle_name) }}">
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $candidate->last_name) }}" required>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" value="{{ old('dob', $candidate->dob ? \Carbon\Carbon::parse($candidate->dob)->format('Y-m-d') : '') }}">
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                        <input type="text" name="mobile" class="form-control font-monospace" value="{{ old('mobile', $candidate->mobile) }}" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold">Email Address</label>
                                        <input type="email" name="email" class="form-control" value="{{ old('email', $candidate->email) }}">
                                    </div>

                                    <div class="col-12 d-flex flex-wrap gap-4 pt-2">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="switchIsActive" name="is_active" value="1" {{ old('is_active', $candidate->is_active ?? true) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="switchIsActive">Account Active (Publicly Visible)</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="switchSelfieVerified" name="selfie_verified" value="1" {{ old('selfie_verified', $candidate->selfie_verified) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold" for="switchSelfieVerified">Selfie Verified</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 2: BASIC, LIFESTYLE & ABOUT
                 ======================================================== -->
            <div class="col-12" id="sec-basic">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-heart-pulse fs-5 text-danger"></i>
                        <h5 class="fw-bold mb-0 text-main">2. Basic, Lifestyle & About</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Marital Status</label>
                                @php $msVal = old('marital_status', $candidate->marital_status); @endphp
                                <select name="marital_status" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach($maritalStatuses as $ms)
                                        <option value="{{ $ms->name }}" {{ $msVal === $ms->name ? 'selected' : '' }}>{{ $ms->name }}</option>
                                    @endforeach
                                    @if($msVal && !$maritalStatuses->contains('name', $msVal))
                                        <option value="{{ $msVal }}" selected>{{ $msVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Height</label>
                                @php $heightVal = old('height', $candidate->height); @endphp
                                <select name="height" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ $heightVal === $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                    @if($heightVal && !$heights->contains('name', $heightVal))
                                        <option value="{{ $heightVal }}" selected>{{ $heightVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Diet</label>
                                @php $dietVal = old('diet', $candidate->diet); @endphp
                                <select name="diet" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach($diets as $d)
                                        <option value="{{ $d->name }}" {{ $dietVal === $d->name ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                    @if($dietVal && !$diets->contains('name', $dietVal))
                                        <option value="{{ $dietVal }}" selected>{{ $dietVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Blood Group</label>
                                @php $bgVal = old('blood_group', $candidate->blood_group); @endphp
                                <select name="blood_group" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                        <option value="{{ $bg }}" {{ $bgVal === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                    @if($bgVal && !in_array($bgVal, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']))
                                        <option value="{{ $bgVal }}" selected>{{ $bgVal }}</option>
                                    @endif
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Health Information</label>
                                <input type="text" name="health_info" class="form-control" value="{{ old('health_info', $candidate->health_info) }}" placeholder="e.g. No Health Problems">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Disability</label>
                                @php $disVal = old('disability', $candidate->disability); @endphp
                                <select name="disability" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['None', 'Physical Disability', 'Other'] as $dis)
                                        <option value="{{ $dis }}" {{ $disVal === $dis ? 'selected' : '' }}>{{ $dis }}</option>
                                    @endforeach
                                    @if($disVal && !in_array($disVal, ['None', 'Physical Disability', 'Other']))
                                        <option value="{{ $disVal }}" selected>{{ $disVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Grew Up In</label>
                                @php $grewUpVal = old('grew_up_in', $candidate->grew_up_in); @endphp
                                <select name="grew_up_in" class="form-select">
                                    <option value="">-- Select Country --</option>
                                    @foreach($countries as $c)
                                        <option value="{{ $c->name }}" {{ $grewUpVal === $c->name ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                    @if($grewUpVal && !$countries->contains('name', $grewUpVal))
                                        <option value="{{ $grewUpVal }}" selected>{{ $grewUpVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Currently Living In</label>
                                <input type="text" name="living_in" class="form-control" value="{{ old('living_in', $candidate->living_in) }}" placeholder="e.g. Kolkata">
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">About Yourself (Bio)</label>
                                <textarea name="about_yourself" rows="4" class="form-control" placeholder="Candidate bio / description...">{{ old('about_yourself', $candidate->about_yourself) }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold d-block mb-2">Hobbies & Interests</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($hobbies as $hb)
                                        @php $isChecked = in_array($hb->name, $currentHobbies); @endphp
                                        <label class="btn btn-sm {{ $isChecked ? 'btn-dark' : 'btn-outline-secondary' }} rounded-pill px-3 hobby-pill">
                                            <input type="checkbox" name="hobbies_interests[]" value="{{ $hb->name }}" class="d-none hobby-checkbox" {{ $isChecked ? 'checked' : '' }}>
                                            {{ $hb->name }}
                                        </label>
                                    @endforeach
                                    @foreach($currentHobbies as $extraHobby)
                                        @if(!$hobbies->contains('name', $extraHobby))
                                            <label class="btn btn-sm btn-dark rounded-pill px-3 hobby-pill">
                                                <input type="checkbox" name="hobbies_interests[]" value="{{ $extraHobby }}" class="d-none hobby-checkbox" checked>
                                                {{ $extraHobby }}
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 3: RELIGION, COMMUNITY & ASTRO
                 ======================================================== -->
            <div class="col-12 col-lg-6" id="sec-religion">
                <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-moon-stars fs-5 text-warning"></i>
                        <h5 class="fw-bold mb-0 text-main">3. Religion, Community & Astro</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Religion</label>
                                @php $relVal = old('religion', $candidate->religion); @endphp
                                <select name="religion" id="selectReligion" class="form-select">
                                    <option value="">-- Select Religion --</option>
                                    @foreach($religions as $rel)
                                        <option value="{{ $rel->name }}" {{ $relVal === $rel->name ? 'selected' : '' }}>{{ $rel->name }}</option>
                                    @endforeach
                                    @if($relVal && !$religions->contains('name', $relVal))
                                        <option value="{{ $relVal }}" selected>{{ $relVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Community / Caste</label>
                                @php $commVal = old('community', $candidate->community); @endphp
                                <select name="community" id="selectCommunity" class="form-select" data-current="{{ $commVal }}">
                                    <option value="">-- Select Community --</option>
                                    @if($commVal)
                                        <option value="{{ $commVal }}" selected>{{ $commVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Sub-Community</label>
                                <input type="text" name="sub_community" class="form-control" value="{{ old('sub_community', $candidate->sub_community) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Gothra</label>
                                <input type="text" name="gothra" class="form-control" value="{{ old('gothra', $candidate->gothra) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Mother Tongue</label>
                                @php
                                    $mtVal = old('mother_tongue', $candidate->mother_tongue);
                                    $motherTongues = ['Bengali', 'Hindi', 'English', 'Urdu', 'Punjabi', 'Marathi', 'Gujarati', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Odia', 'Assamese', 'Nepali', 'Bhojpuri', 'Maithili', 'Other'];
                                @endphp
                                <select name="mother_tongue" class="form-select">
                                    <option value="">-- Select Mother Tongue --</option>
                                    @foreach($motherTongues as $mt)
                                        <option value="{{ $mt }}" {{ $mtVal === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                                    @endforeach
                                    @if($mtVal && !in_array($mtVal, $motherTongues))
                                        <option value="{{ $mtVal }}" selected>{{ $mtVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Manglik Status</label>
                                @php $manglikVal = old('manglik', $candidate->manglik); @endphp
                                <select name="manglik" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(["Don't Know", 'No', 'Yes', 'Not Manglik', 'Manglik', 'Anshik Manglik'] as $m)
                                        <option value="{{ $m }}" {{ $manglikVal === $m ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                    @if($manglikVal && !in_array($manglikVal, ["Don't Know", 'No', 'Yes', 'Not Manglik', 'Manglik', 'Anshik Manglik']))
                                        <option value="{{ $manglikVal }}" selected>{{ $manglikVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Time of Birth</label>
                                <input type="text" name="time_of_birth" class="form-control" value="{{ old('time_of_birth', $candidate->time_of_birth) }}" placeholder="e.g. 08:30 AM">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">City of Birth</label>
                                <input type="text" name="city_of_birth" class="form-control" value="{{ old('city_of_birth', $candidate->city_of_birth) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 4: LOCATION & ADDRESS
                 ======================================================== -->
            <div class="col-12 col-lg-6" id="sec-location">
                <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt-fill fs-5" style="color: var(--brand-forest-medium);"></i>
                        <h5 class="fw-bold mb-0 text-main">4. Location & Address</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Country</label>
                                @php $countryVal = old('country', $candidate->country); @endphp
                                <select name="country" id="selectCountry" class="form-select" data-current="{{ $countryVal }}">
                                    <option value="">-- Select Country --</option>
                                    @foreach($countries as $c)
                                        <option value="{{ $c->name }}" {{ $countryVal === $c->name ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                    @if($countryVal && !$countries->contains('name', $countryVal))
                                        <option value="{{ $countryVal }}" selected>{{ $countryVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">State</label>
                                @php $stateVal = old('state', $candidate->state); @endphp
                                <select name="state" id="selectState" class="form-select" data-current="{{ $stateVal }}">
                                    <option value="">-- Select State --</option>
                                    @if($stateVal)
                                        <option value="{{ $stateVal }}" selected>{{ $stateVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">City / District</label>
                                @php $cityVal = old('city', $candidate->city); @endphp
                                <select name="city" id="selectCity" class="form-select" data-current="{{ $cityVal }}">
                                    <option value="">-- Select City --</option>
                                    @if($cityVal)
                                        <option value="{{ $cityVal }}" selected>{{ $cityVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Police Station</label>
                                <input type="text" name="police_st" class="form-control" value="{{ old('police_st', $candidate->police_st) }}">
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label small fw-semibold">Pincode</label>
                                <input type="text" name="pincode" class="form-control font-monospace" value="{{ old('pincode', $candidate->pincode) }}">
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label small fw-semibold">Zip Code</label>
                                <input type="text" name="zip_code" class="form-control font-monospace" value="{{ old('zip_code', $candidate->zip_code) }}">
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label small fw-semibold">Residency Status</label>
                                @php $resVal = old('residency_status', $candidate->residency_status); @endphp
                                <select name="residency_status" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['Citizen', 'Permanent Resident', 'Work Permit', 'Student Visa'] as $resOpt)
                                        <option value="{{ $resOpt }}" {{ $resVal === $resOpt ? 'selected' : '' }}>{{ $resOpt }}</option>
                                    @endforeach
                                    @if($resVal && !in_array($resVal, ['Citizen', 'Permanent Resident', 'Work Permit', 'Student Visa']))
                                        <option value="{{ $resVal }}" selected>{{ $resVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Full Address</label>
                                <textarea name="full_address" rows="2" class="form-control">{{ old('full_address', $candidate->full_address) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 5: EDUCATION & CAREER
                 ======================================================== -->
            <div class="col-12 col-lg-6" id="sec-education">
                <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-mortarboard-fill fs-5 text-info"></i>
                        <h5 class="fw-bold mb-0 text-main">5. Education & Career</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Highest Qualification</label>
                                @php $qualVal = old('highest_qualification', $candidate->highest_qualification); @endphp
                                <select name="highest_qualification" class="form-select">
                                    <option value="">-- Select Qualification --</option>
                                    @foreach($qualifications as $q)
                                        <option value="{{ $q->name }}" {{ $qualVal === $q->name ? 'selected' : '' }}>{{ $q->name }}</option>
                                    @endforeach
                                    @if($qualVal && !$qualifications->contains('name', $qualVal))
                                        <option value="{{ $qualVal }}" selected>{{ $qualVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">College / University Name</label>
                                <input type="text" name="college_name" class="form-control" value="{{ old('college_name', $candidate->college_name) }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">College Address</label>
                                <input type="text" name="college_address" class="form-control" value="{{ old('college_address', $candidate->college_address) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Working With</label>
                                @php $wwVal = old('working_with', $candidate->working_with); @endphp
                                <select name="working_with" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach($workingWiths as $ww)
                                        <option value="{{ $ww->name }}" {{ $wwVal === $ww->name ? 'selected' : '' }}>{{ $ww->name }}</option>
                                    @endforeach
                                    @if($wwVal && !$workingWiths->contains('name', $wwVal))
                                        <option value="{{ $wwVal }}" selected>{{ $wwVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Profession</label>
                                <input type="text" name="profession" class="form-control" value="{{ old('profession', $candidate->profession) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Designation / Role</label>
                                <input type="text" name="designation" class="form-control" value="{{ old('designation', $candidate->designation) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Company Name</label>
                                <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $candidate->company_name) }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Company Address</label>
                                <input type="text" name="company_address" class="form-control" value="{{ old('company_address', $candidate->company_address) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Income Type</label>
                                @php $incTypeVal = old('income_type', $candidate->income_type); @endphp
                                <select name="income_type" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['Yearly', 'Monthly'] as $it)
                                        <option value="{{ $it }}" {{ $incTypeVal === $it ? 'selected' : '' }}>{{ $it }}</option>
                                    @endforeach
                                    @if($incTypeVal && !in_array($incTypeVal, ['Yearly', 'Monthly']))
                                        <option value="{{ $incTypeVal }}" selected>{{ $incTypeVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Annual Income</label>
                                @php $incVal = old('annual_income', $candidate->annual_income); @endphp
                                <select name="annual_income" class="form-select">
                                    <option value="">-- Select Annual Income --</option>
                                    @foreach($incomes as $inc)
                                        <option value="{{ $inc->name }}" {{ $incVal === $inc->name ? 'selected' : '' }}>{{ $inc->name }}</option>
                                    @endforeach
                                    @if($incVal && !$incomes->contains('name', $incVal))
                                        <option value="{{ $incVal }}" selected>{{ $incVal }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 6: FAMILY DETAILS
                 ======================================================== -->
            <div class="col-12 col-lg-6" id="sec-family">
                <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill fs-5 text-success"></i>
                        <h5 class="fw-bold mb-0 text-main">6. Family Details</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Father's Profession</label>
                                <input type="text" name="father_profession" class="form-control" value="{{ old('father_profession', $candidate->father_profession) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Mother's Profession</label>
                                <input type="text" name="mother_profession" class="form-control" value="{{ old('mother_profession', $candidate->mother_profession) }}">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Family Type</label>
                                @php $ftVal = old('family_type', $candidate->family_type); @endphp
                                <select name="family_type" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['Joint Family', 'Nuclear Family', 'Nuclear', 'Joint', 'Other', 'Others'] as $ft)
                                        <option value="{{ $ft }}" {{ $ftVal === $ft ? 'selected' : '' }}>{{ $ft }}</option>
                                    @endforeach
                                    @if($ftVal && !in_array($ftVal, ['Joint Family', 'Nuclear Family', 'Nuclear', 'Joint', 'Other', 'Others']))
                                        <option value="{{ $ftVal }}" selected>{{ $ftVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold">Family Financial Status</label>
                                @php $ffsVal = old('family_financial_status', $candidate->family_financial_status); @endphp
                                <select name="family_financial_status" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['Middle Class', 'Upper Middle Class', 'Rich / Affluent', 'High Class'] as $ffs)
                                        <option value="{{ $ffs }}" {{ $ffsVal === $ffs ? 'selected' : '' }}>{{ $ffs }}</option>
                                    @endforeach
                                    @if($ffsVal && !in_array($ffsVal, ['Middle Class', 'Upper Middle Class', 'Rich / Affluent', 'High Class']))
                                        <option value="{{ $ffsVal }}" selected>{{ $ffsVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Family Location</label>
                                <input type="text" name="family_location" class="form-control" value="{{ old('family_location', $candidate->family_location) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Brothers Count</label>
                                <input type="number" name="brothers_count" min="0" max="20" class="form-control" value="{{ old('brothers_count', $candidate->brothers_count ?? 0) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Sisters Count</label>
                                <input type="number" name="sisters_count" min="0" max="20" class="form-control" value="{{ old('sisters_count', $candidate->sisters_count ?? 0) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 7: PARTNER PREFERENCES
                 ======================================================== -->
            <div class="col-12" id="sec-preferences">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-heart-fill fs-5 text-danger"></i>
                        <h5 class="fw-bold mb-0 text-main">7. Partner Preferences</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-6 col-sm-3 col-md-2">
                                <label class="form-label small fw-semibold">Min Age</label>
                                <input type="number" name="pref_age_min" min="18" max="80" class="form-control" value="{{ old('pref_age_min', $candidate->pref_age_min) }}">
                            </div>
                            <div class="col-6 col-sm-3 col-md-2">
                                <label class="form-label small fw-semibold">Max Age</label>
                                <input type="number" name="pref_age_max" min="18" max="80" class="form-control" value="{{ old('pref_age_max', $candidate->pref_age_max) }}">
                            </div>
                            <div class="col-6 col-sm-3 col-md-2">
                                <label class="form-label small fw-semibold">Min Height</label>
                                @php $pHMin = old('pref_height_min', $candidate->pref_height_min); @endphp
                                <select name="pref_height_min" class="form-select">
                                    <option value="">-- Any --</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ $pHMin === $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                    @if($pHMin && !$heights->contains('name', $pHMin))
                                        <option value="{{ $pHMin }}" selected>{{ $pHMin }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-6 col-sm-3 col-md-2">
                                <label class="form-label small fw-semibold">Max Height</label>
                                @php $pHMax = old('pref_height_max', $candidate->pref_height_max); @endphp
                                <select name="pref_height_max" class="form-select">
                                    <option value="">-- Any --</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ $pHMax === $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                    @if($pHMax && !$heights->contains('name', $pHMax))
                                        <option value="{{ $pHMax }}" selected>{{ $pHMax }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-semibold">Preferred Marital Status</label>
                                @php $pMs = old('pref_marital_status', $candidate->pref_marital_status); @endphp
                                <select name="pref_marital_status" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pMs === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($maritalStatuses as $ms)
                                        <option value="{{ $ms->name }}" {{ $pMs === $ms->name ? 'selected' : '' }}>{{ $ms->name }}</option>
                                    @endforeach
                                    @if($pMs && $pMs !== 'Any' && !$maritalStatuses->contains('name', $pMs))
                                        <option value="{{ $pMs }}" selected>{{ $pMs }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Religion</label>
                                @php $pRel = old('pref_religion', $candidate->pref_religion); @endphp
                                <select name="pref_religion" id="selectPrefReligion" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pRel === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($religions as $rel)
                                        <option value="{{ $rel->name }}" {{ $pRel === $rel->name ? 'selected' : '' }}>{{ $rel->name }}</option>
                                    @endforeach
                                    @if($pRel && $pRel !== 'Any' && !$religions->contains('name', $pRel))
                                        <option value="{{ $pRel }}" selected>{{ $pRel }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Community</label>
                                @php $pComm = old('pref_community', $candidate->pref_community); @endphp
                                <select name="pref_community" id="selectPrefCommunity" class="form-select" data-current="{{ $pComm }}">
                                    <option value="">-- Any --</option>
                                    @if($pComm)
                                        <option value="{{ $pComm }}" selected>{{ $pComm }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Mother Tongue</label>
                                @php $pMt = old('pref_mother_tongue', $candidate->pref_mother_tongue); @endphp
                                <select name="pref_mother_tongue" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pMt === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach(['Bengali', 'Hindi', 'English', 'Urdu', 'Punjabi', 'Marathi', 'Gujarati', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Odia', 'Assamese', 'Nepali', 'Bhojpuri', 'Maithili', 'Other'] as $mt)
                                        <option value="{{ $mt }}" {{ $pMt === $mt ? 'selected' : '' }}>{{ $mt }}</option>
                                    @endforeach
                                    @if($pMt && $pMt !== 'Any' && !in_array($pMt, ['Bengali', 'Hindi', 'English', 'Urdu', 'Punjabi', 'Marathi', 'Gujarati', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Odia', 'Assamese', 'Nepali', 'Bhojpuri', 'Maithili', 'Other']))
                                        <option value="{{ $pMt }}" selected>{{ $pMt }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Country</label>
                                @php $pCountry = old('pref_country', $candidate->pref_country); @endphp
                                <select name="pref_country" id="selectPrefCountry" class="form-select" data-current="{{ $pCountry }}">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pCountry === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($countries as $c)
                                        <option value="{{ $c->name }}" {{ $pCountry === $c->name ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                    @if($pCountry && $pCountry !== 'Any' && !$countries->contains('name', $pCountry))
                                        <option value="{{ $pCountry }}" selected>{{ $pCountry }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred State</label>
                                @php $pState = old('pref_state', $candidate->pref_state); @endphp
                                <select name="pref_state" id="selectPrefState" class="form-select" data-current="{{ $pState }}">
                                    <option value="">-- Any --</option>
                                    @if($pState)
                                        <option value="{{ $pState }}" selected>{{ $pState }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred City</label>
                                @php $pCity = old('pref_city', $candidate->pref_city); @endphp
                                <select name="pref_city" id="selectPrefCity" class="form-select" data-current="{{ $pCity }}">
                                    <option value="">-- Any --</option>
                                    @if($pCity)
                                        <option value="{{ $pCity }}" selected>{{ $pCity }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Education</label>
                                @php $pEdu = old('pref_education', $candidate->pref_education); @endphp
                                <select name="pref_education" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pEdu === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($qualifications as $q)
                                        <option value="{{ $q->name }}" {{ $pEdu === $q->name ? 'selected' : '' }}>{{ $q->name }}</option>
                                    @endforeach
                                    @if($pEdu && $pEdu !== 'Any' && !$qualifications->contains('name', $pEdu))
                                        <option value="{{ $pEdu }}" selected>{{ $pEdu }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Working With</label>
                                @php $pWw = old('pref_working_with', $candidate->pref_working_with); @endphp
                                <select name="pref_working_with" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pWw === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($workingWiths as $ww)
                                        <option value="{{ $ww->name }}" {{ $pWw === $ww->name ? 'selected' : '' }}>{{ $ww->name }}</option>
                                    @endforeach
                                    @if($pWw && $pWw !== 'Any' && !$workingWiths->contains('name', $pWw))
                                        <option value="{{ $pWw }}" selected>{{ $pWw }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Profession</label>
                                <input type="text" name="pref_profession" class="form-control" value="{{ old('pref_profession', $candidate->pref_profession) }}" placeholder="Any / Specific">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Annual Income</label>
                                @php $pInc = old('pref_annual_income', $candidate->pref_annual_income); @endphp
                                <select name="pref_annual_income" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pInc === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($incomes as $inc)
                                        <option value="{{ $inc->name }}" {{ $pInc === $inc->name ? 'selected' : '' }}>{{ $inc->name }}</option>
                                    @endforeach
                                    @if($pInc && $pInc !== 'Any' && !$incomes->contains('name', $pInc))
                                        <option value="{{ $pInc }}" selected>{{ $pInc }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Preferred Diet</label>
                                @php $pDiet = old('pref_diet', $candidate->pref_diet); @endphp
                                <select name="pref_diet" class="form-select">
                                    <option value="">-- Any --</option>
                                    <option value="Any" {{ $pDiet === 'Any' ? 'selected' : '' }}>Any</option>
                                    @foreach($diets as $d)
                                        <option value="{{ $d->name }}" {{ $pDiet === $d->name ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                    @if($pDiet && $pDiet !== 'Any' && !$diets->contains('name', $pDiet))
                                        <option value="{{ $pDiet }}" selected>{{ $pDiet }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small fw-semibold">Profile Managed By</label>
                                @php $pMgr = old('pref_profile_managed_by', $candidate->pref_profile_managed_by); @endphp
                                <select name="pref_profile_managed_by" class="form-select">
                                    <option value="">-- Any --</option>
                                    @foreach(['Any', 'Self', 'Parents', 'Sibling', 'Relative / Friend'] as $mgr)
                                        <option value="{{ $mgr }}" {{ $pMgr === $mgr ? 'selected' : '' }}>{{ $mgr }}</option>
                                    @endforeach
                                    @if($pMgr && !in_array($pMgr, ['Any', 'Self', 'Parents', 'Sibling', 'Relative / Friend']))
                                        <option value="{{ $pMgr }}" selected>{{ $pMgr }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 8: AADHAAR DOCUMENTS & BLUE TICK KYC
                 ======================================================== -->
            <div class="col-12" id="sec-aadhaar">
                <div class="card border-0 shadow-sm rounded-4 bg-white" style="border: 1px solid rgba(13, 110, 253, 0.2) !important;">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-patch-check-fill fs-5 text-primary"></i>
                            <h5 class="fw-bold mb-0 text-main">8. Aadhaar Documents & Blue Tick KYC</h5>
                        </div>
                        @if($latestBluetick)
                            @if((int)$latestBluetick->is_accept === 1)
                                <span class="badge-table success"><i class="bi bi-patch-check-fill"></i> Currently Approved</span>
                            @elseif((int)$latestBluetick->is_accept === 0)
                                <span class="badge-table pending"><i class="bi bi-clock-history"></i> Pending Review</span>
                            @else
                                <span class="badge-table failed"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                            @endif
                        @else
                            <span class="badge bg-light text-muted border">No KYC Record Yet</span>
                        @endif
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Aadhaar Number (12 Digits)</label>
                                <input type="text" name="aadhar_number" class="form-control font-monospace" maxlength="20" value="{{ $currentAadhar }}" placeholder="123456789012">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Blue Tick Verification Status</label>
                                @php
                                    $btStatus = old('bluetick_status', $latestBluetick ? (string)$latestBluetick->is_accept : 'none');
                                @endphp
                                <select name="bluetick_status" class="form-select">
                                    <option value="none" {{ $btStatus === 'none' ? 'selected' : '' }}>-- Keep / Not Submitted --</option>
                                    <option value="0" {{ $btStatus === '0' ? 'selected' : '' }}>Pending Review (0)</option>
                                    <option value="1" {{ $btStatus === '1' ? 'selected' : '' }}>Approved & Blue Tick Active (1)</option>
                                    <option value="2" {{ $btStatus === '2' ? 'selected' : '' }}>Rejected (2)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Admin KYC Notes / Rejection Reason</label>
                                <input type="text" name="bluetick_admin_notes" class="form-control" value="{{ old('bluetick_admin_notes', $latestBluetick->admin_notes ?? '') }}" placeholder="Optional note for verification">
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Aadhaar Front -->
                            <div class="col-12 col-md-6">
                                <div class="border rounded-4 p-3 bg-light h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-bold small text-main"><i class="bi bi-card-image text-primary me-1"></i> Aadhaar Card - Front Side</span>
                                        @if($latestBluetick && $latestBluetick->aadhar_photo_front)
                                            <a href="{{ asset('storage/' . $latestBluetick->aadhar_photo_front) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">
                                                <i class="bi bi-box-arrow-up-right"></i> Open Full
                                            </a>
                                        @endif
                                    </div>
                                    <div class="bg-white rounded-3 border text-center p-2 mb-3 d-flex align-items-center justify-content-center" style="height: 200px; overflow: hidden;">
                                        @if($latestBluetick && $latestBluetick->aadhar_photo_front)
                                            <img src="{{ asset('storage/' . $latestBluetick->aadhar_photo_front) }}" id="previewAadharFront" alt="Aadhaar Front" class="img-fluid rounded-2" style="max-height: 185px; object-fit: contain;">
                                        @else
                                            <img src="" id="previewAadharFront" alt="Aadhaar Front" class="img-fluid rounded-2 d-none" style="max-height: 185px; object-fit: contain;">
                                            <div id="placeholderAadharFront" class="text-muted small">
                                                <i class="bi bi-file-earmark-image fs-2 d-block mb-1"></i>
                                                No front document uploaded
                                            </div>
                                        @endif
                                    </div>
                                    <input type="file" name="aadhar_photo_front" id="inputAadharFront" class="form-control form-control-sm" accept="image/*">
                                    @if($latestBluetick && $latestBluetick->aadhar_photo_front)
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_aadhar_front" value="1" id="removeAadharFront">
                                            <label class="form-check-label small text-danger" for="removeAadharFront">Remove existing front photo</label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Aadhaar Back -->
                            <div class="col-12 col-md-6">
                                <div class="border rounded-4 p-3 bg-light h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-bold small text-main"><i class="bi bi-card-image text-primary me-1"></i> Aadhaar Card - Back Side</span>
                                        @if($latestBluetick && $latestBluetick->aadhar_photo_back)
                                            <a href="{{ asset('storage/' . $latestBluetick->aadhar_photo_back) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">
                                                <i class="bi bi-box-arrow-up-right"></i> Open Full
                                            </a>
                                        @endif
                                    </div>
                                    <div class="bg-white rounded-3 border text-center p-2 mb-3 d-flex align-items-center justify-content-center" style="height: 200px; overflow: hidden;">
                                        @if($latestBluetick && $latestBluetick->aadhar_photo_back)
                                            <img src="{{ asset('storage/' . $latestBluetick->aadhar_photo_back) }}" id="previewAadharBack" alt="Aadhaar Back" class="img-fluid rounded-2" style="max-height: 185px; object-fit: contain;">
                                        @else
                                            <img src="" id="previewAadharBack" alt="Aadhaar Back" class="img-fluid rounded-2 d-none" style="max-height: 185px; object-fit: contain;">
                                            <div id="placeholderAadharBack" class="text-muted small">
                                                <i class="bi bi-file-earmark-image fs-2 d-block mb-1"></i>
                                                No back document uploaded
                                            </div>
                                        @endif
                                    </div>
                                    <input type="file" name="aadhar_photo_back" id="inputAadharBack" class="form-control form-control-sm" accept="image/*">
                                    @if($latestBluetick && $latestBluetick->aadhar_photo_back)
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_aadhar_back" value="1" id="removeAadharBack">
                                            <label class="form-check-label small text-danger" for="removeAadharBack">Remove existing back photo</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================
                 SECTION 9: PRIVACY & CONTACT SETTINGS
                 ======================================================== -->
            <div class="col-12" id="sec-privacy">
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill fs-5 text-secondary"></i>
                        <h5 class="fw-bold mb-0 text-main">9. Contact & Photo Privacy Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Contact Display Option</label>
                                @php $cdoVal = old('contact_display_option', $candidate->contact_display_option); @endphp
                                <select name="contact_display_option" class="form-select">
                                    <option value="">-- Default --</option>
                                    @foreach([
                                        'Visible to all Premium Members',
                                        'Visible only after I accept connection',
                                        'Hide my contact details from all'
                                    ] as $cdo)
                                        <option value="{{ $cdo }}" {{ $cdoVal === $cdo ? 'selected' : '' }}>{{ $cdo }}</option>
                                    @endforeach
                                    @if($cdoVal && !in_array($cdoVal, ['Visible to all Premium Members', 'Visible only after I accept connection', 'Hide my contact details from all']))
                                        <option value="{{ $cdoVal }}" selected>{{ $cdoVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Profile Photo Privacy</label>
                                @php $ppVal = old('photo_privacy', $candidate->photo_privacy); @endphp
                                <select name="photo_privacy" class="form-select">
                                    <option value="">-- Default --</option>
                                    @foreach([
                                        'Visible to all Members (Recommended)',
                                        'Visible to Members I like and to all Premium Members',
                                        'Visible only to Members I like'
                                    ] as $pp)
                                        <option value="{{ $pp }}" {{ $ppVal === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                    @endforeach
                                    @if($ppVal && !in_array($ppVal, ['Visible to all Members (Recommended)', 'Visible to Members I like and to all Premium Members', 'Visible only to Members I like']))
                                        <option value="{{ $ppVal }}" selected>{{ $ppVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold">Album Privacy</label>
                                @php $apVal = old('album_privacy', $candidate->album_privacy); @endphp
                                <select name="album_privacy" class="form-select">
                                    <option value="">-- Default --</option>
                                    @foreach([
                                        'Visible to all Members',
                                        'Visible to all with request',
                                        'Blur until request accepted',
                                        'Visible to Members I like and to all Premium Members',
                                        'Only visible to members I like'
                                    ] as $ap)
                                        <option value="{{ $ap }}" {{ $apVal === $ap ? 'selected' : '' }}>{{ $ap }}</option>
                                    @endforeach
                                    @if($apVal && !in_array($apVal, ['Visible to all Members', 'Visible to all with request', 'Blur until request accepted', 'Visible to Members I like and to all Premium Members', 'Only visible to members I like']))
                                        <option value="{{ $apVal }}" selected>{{ $apVal }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Sticky Bottom Save Bar -->
        <div class="card border-0 shadow-lg rounded-4 mt-4 sticky-bottom bg-white" style="bottom: 12px; z-index: 20; border: 1px solid rgba(11, 19, 15, 0.1) !important;">
            <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="small text-muted">
                    Editing: <strong class="text-main">{{ $candidate->first_name }} {{ $candidate->last_name }}</strong> ({{ $displayCode }})
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.candidates.show', $candidate->id) }}" class="btn-custom btn-custom-light">
                        Cancel
                    </a>
                    <button type="submit" class="btn-custom btn-custom-primary px-4">
                        <i class="bi bi-check2-circle"></i>
                        <span>Save All Changes</span>
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Live Image Previews (Profile Photo, Aadhaar Front, Aadhaar Back)
    function bindImagePreview(inputId, imgId, placeholderId = null) {
        const input = document.getElementById(inputId);
        const img = document.getElementById(imgId);
        const placeholder = placeholderId ? document.getElementById(placeholderId) : null;
        if (!input || !img) return;

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                img.classList.remove('d-none');
                if (placeholder) placeholder.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    bindImagePreview('inputProfilePhoto', 'previewProfilePhoto');
    bindImagePreview('inputAadharFront', 'previewAadharFront', 'placeholderAadharFront');
    bindImagePreview('inputAadharBack', 'previewAadharBack', 'placeholderAadharBack');

    // 2. Hobbies Pill Toggle Styling
    document.querySelectorAll('.hobby-checkbox').forEach(cb => {
        cb.addEventListener('change', function () {
            const label = this.closest('.hobby-pill');
            if (!label) return;
            if (this.checked) {
                label.classList.remove('btn-outline-secondary');
                label.classList.add('btn-dark');
            } else {
                label.classList.remove('btn-dark');
                label.classList.add('btn-outline-secondary');
            }
        });
    });

    // 3. Dynamic Cascading Dropdowns (Religion -> Community & Country -> State -> City)
    const religionMap = @json($religions->mapWithKeys(fn($r) => [$r->name => $r->communities->pluck('name')->values()]));
    const countryData = @json($countries->mapWithKeys(fn($c) => [$c->name => $c->states->mapWithKeys(fn($s) => [$s->name => $s->cities->pluck('name')->values()])]));

    function populateSelect(selectEl, options, selectedVal, placeholder, includeAny = false) {
        if (!selectEl) return;
        selectEl.innerHTML = '';

        const phOpt = document.createElement('option');
        phOpt.value = '';
        phOpt.textContent = placeholder;
        selectEl.appendChild(phOpt);

        if (includeAny) {
            const anyOpt = document.createElement('option');
            anyOpt.value = 'Any';
            anyOpt.textContent = 'Any';
            selectEl.appendChild(anyOpt);
        }

        const cleanList = Array.isArray(options) ? options : [];
        cleanList.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            selectEl.appendChild(opt);
        });

        if (selectedVal && selectedVal !== '' && !(includeAny && selectedVal === 'Any') && !cleanList.includes(selectedVal)) {
            const extraOpt = document.createElement('option');
            extraOpt.value = selectedVal;
            extraOpt.textContent = selectedVal;
            selectEl.appendChild(extraOpt);
        }

        selectEl.value = selectedVal || '';
    }

    // Candidate Religion -> Community
    const selectReligion = document.getElementById('selectReligion');
    const selectCommunity = document.getElementById('selectCommunity');
    if (selectReligion && selectCommunity) {
        const initialComm = selectCommunity.getAttribute('data-current') || '';
        populateSelect(selectCommunity, religionMap[selectReligion.value] || [], initialComm, '-- Select Community --');

        selectReligion.addEventListener('change', () => {
            populateSelect(selectCommunity, religionMap[selectReligion.value] || [], '', '-- Select Community --');
        });
    }

    // Candidate Country -> State -> City
    const selectCountry = document.getElementById('selectCountry');
    const selectState = document.getElementById('selectState');
    const selectCity = document.getElementById('selectCity');
    if (selectCountry && selectState && selectCity) {
        const initState = selectState.getAttribute('data-current') || '';
        const initCity = selectCity.getAttribute('data-current') || '';

        const initStates = countryData[selectCountry.value] ? Object.keys(countryData[selectCountry.value]) : [];
        populateSelect(selectState, initStates, initState, '-- Select State --');

        const initCities = (countryData[selectCountry.value] && countryData[selectCountry.value][selectState.value])
            ? countryData[selectCountry.value][selectState.value] : [];
        populateSelect(selectCity, initCities, initCity, '-- Select City --');

        selectCountry.addEventListener('change', () => {
            const states = countryData[selectCountry.value] ? Object.keys(countryData[selectCountry.value]) : [];
            populateSelect(selectState, states, '', '-- Select State --');
            populateSelect(selectCity, [], '', '-- Select City --');
        });

        selectState.addEventListener('change', () => {
            const cities = (countryData[selectCountry.value] && countryData[selectCountry.value][selectState.value])
                ? countryData[selectCountry.value][selectState.value] : [];
            populateSelect(selectCity, cities, '', '-- Select City --');
        });
    }

    // Partner Preferences: Religion -> Community
    const selectPrefReligion = document.getElementById('selectPrefReligion');
    const selectPrefCommunity = document.getElementById('selectPrefCommunity');
    if (selectPrefReligion && selectPrefCommunity) {
        const initPrefComm = selectPrefCommunity.getAttribute('data-current') || '';
        populateSelect(selectPrefCommunity, religionMap[selectPrefReligion.value] || [], initPrefComm, '-- Any --', true);

        selectPrefReligion.addEventListener('change', () => {
            populateSelect(selectPrefCommunity, religionMap[selectPrefReligion.value] || [], '', '-- Any --', true);
        });
    }

    // Partner Preferences: Country -> State -> City
    const selectPrefCountry = document.getElementById('selectPrefCountry');
    const selectPrefState = document.getElementById('selectPrefState');
    const selectPrefCity = document.getElementById('selectPrefCity');
    if (selectPrefCountry && selectPrefState && selectPrefCity) {
        const initPrefState = selectPrefState.getAttribute('data-current') || '';
        const initPrefCity = selectPrefCity.getAttribute('data-current') || '';

        const prefStates = countryData[selectPrefCountry.value] ? Object.keys(countryData[selectPrefCountry.value]) : [];
        populateSelect(selectPrefState, prefStates, initPrefState, '-- Any --', true);

        const prefCities = (countryData[selectPrefCountry.value] && countryData[selectPrefCountry.value][selectPrefState.value])
            ? countryData[selectPrefCountry.value][selectPrefState.value] : [];
        populateSelect(selectPrefCity, prefCities, initPrefCity, '-- Any --', true);

        selectPrefCountry.addEventListener('change', () => {
            const states = countryData[selectPrefCountry.value] ? Object.keys(countryData[selectPrefCountry.value]) : [];
            populateSelect(selectPrefState, states, '', '-- Any --', true);
            populateSelect(selectPrefCity, [], '', '-- Any --', true);
        });

        selectPrefState.addEventListener('change', () => {
            const cities = (countryData[selectPrefCountry.value] && countryData[selectPrefCountry.value][selectPrefState.value])
                ? countryData[selectPrefCountry.value][selectPrefState.value] : [];
            populateSelect(selectPrefCity, cities, '', '-- Any --', true);
        });
    }
});
</script>
@endpush
