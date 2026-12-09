<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admission Application — Scholara</title>
    <style>
        :root { --indigo: #1A1B4B; --gold: #E9B44C; --bg: #f8fafc; --text: #0f172a; --muted: #475569; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); }
        header { background: var(--indigo); color: #fff; padding: 2rem 1rem; border-bottom: 4px solid var(--gold); text-align: center; }
        header h1 { margin: 0; font-size: 1.75rem; }
        header p { margin: 0.5rem 0 0; color: #cbd5e1; }
        .container { max-width: 820px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #fff; border-radius: 0.75rem; padding: 2rem; box-shadow: 0 10px 25px rgba(26, 27, 75, 0.08); }
        h2 { color: var(--indigo); font-size: 1.125rem; border-bottom: 2px solid var(--gold); padding-bottom: 0.5rem; margin-top: 1.5rem; }
        h2:first-child { margin-top: 0; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.35rem; color: var(--indigo); }
        input, select, textarea { width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.95rem; }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--gold); border-color: var(--indigo); }
        .error { color: #dc2626; font-size: 0.8rem; margin-top: 0.25rem; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.25rem; }
        .btn { display: inline-block; margin-top: 1.5rem; background: var(--indigo); color: #fff; border: 0; padding: 0.85rem 1.75rem; border-radius: 0.5rem; font-weight: 700; cursor: pointer; font-size: 1rem; }
        .btn:hover { background: #26286b; }
        .gold-accent { color: var(--gold); }
    </style>
</head>
<body>
    <header>
        <h1>Scholara <span class="gold-accent">Admissions</span></h1>
        <p>Submit your online admission application</p>
    </header>

    <div class="container">
        <div class="card">
            @if ($errors->any())
                <div class="alert-error">
                    <strong>Please correct the errors below:</strong>
                    <ul style="margin: 0.5rem 0 0; padding-left: 1.25rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admission.store') }}" enctype="multipart/form-data">
                @csrf

                <h2>Student Information</h2>
                <div class="grid">
                    @if($schools->count() > 1)
                        <div>
                            <label for="school_id">School</label>
                            <select id="school_id" name="school_id" required>
                                @foreach($schools as $school)
                                    <option value="{{ $school->id }}" @selected(old('school_id') == $school->id)>{{ $school->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($schools->count() === 1)
                        <input type="hidden" name="school_id" value="{{ $schools->first()->id }}">
                    @endif

                    <div>
                        <label for="first_name">First Name *</label>
                        <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required maxlength="100">
                        @error('first_name') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="middle_name">Middle Name</label>
                        <input id="middle_name" type="text" name="middle_name" value="{{ old('middle_name') }}" maxlength="100">
                    </div>

                    <div>
                        <label for="last_name">Last Name *</label>
                        <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required maxlength="100">
                        @error('last_name') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select gender</option>
                            <option value="male" @selected(old('gender') === 'male')>Male</option>
                            <option value="female" @selected(old('gender') === 'female')>Female</option>
                            <option value="other" @selected(old('gender') === 'other')>Other</option>
                        </select>
                        @error('gender') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="dob">Date of Birth *</label>
                        <input id="dob" type="date" name="dob" value="{{ old('dob') }}" required>
                        @error('dob') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="class_applying_for">Class Applying For *</label>
                        <input id="class_applying_for" type="text" name="class_applying_for" value="{{ old('class_applying_for') }}" placeholder="e.g. JSS1, Grade 5" required>
                        @error('class_applying_for') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="term">Term</label>
                        <input id="term" type="text" name="term" value="{{ old('term') }}" placeholder="e.g. First Term">
                    </div>

                    <div>
                        <label for="previous_school">Previous School</label>
                        <input id="previous_school" type="text" name="previous_school" value="{{ old('previous_school') }}">
                    </div>
                </div>

                <h2>Guardian Information</h2>
                <div class="grid">
                    <div>
                        <label for="guardian_name">Guardian Full Name *</label>
                        <input id="guardian_name" type="text" name="guardian_name" value="{{ old('guardian_name') }}" required>
                        @error('guardian_name') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="guardian_phone">Guardian Phone (Nigerian format) *</label>
                        <input id="guardian_phone" type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" placeholder="08012345678" required>
                        @error('guardian_phone') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="guardian_email">Guardian Email *</label>
                        <input id="guardian_email" type="email" name="guardian_email" value="{{ old('guardian_email') }}" required>
                        @error('guardian_email') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label for="guardian_relationship">Relationship *</label>
                        <select id="guardian_relationship" name="guardian_relationship" required>
                            <option value="father" @selected(old('guardian_relationship') === 'father')>Father</option>
                            <option value="mother" @selected(old('guardian_relationship') === 'mother')>Mother</option>
                            <option value="guardian" @selected(old('guardian_relationship', 'guardian') === 'guardian')>Guardian</option>
                            <option value="other" @selected(old('guardian_relationship') === 'other')>Other</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 1rem;">
                    <label for="address">Residential Address *</label>
                    <textarea id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                    @error('address') <div class="error">{{ $message }}</div> @enderror
                </div>

                <h2>Supporting Documents</h2>
                <div>
                    <label for="documents">Upload Documents (PDF, JPG, PNG — max 5 files, 2MB each)</label>
                    <input id="documents" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png">
                    @error('documents') <div class="error">{{ $message }}</div> @enderror
                    @error('documents.*') <div class="error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn">Submit Application</button>
            </form>
        </div>
    </div>
</body>
</html>
