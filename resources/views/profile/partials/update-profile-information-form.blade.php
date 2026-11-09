<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">

    @csrf
    @method('patch')

    <div class="text-center mb-4">

        @if($user->avatar)
            <img src="{{ asset('storage/'.$user->avatar) }}"
                 id="avatarPreview"
                 class="profile-avatar-edit mb-3">
        @else
            <img src="{{ asset('images/default-avatar.png') }}"
                 id="avatarPreview"
                 class="profile-avatar-edit mb-3">
        @endif

        <div>

            <label for="avatar" class="btn btn-outline-gold">

                <i class="bi bi-camera me-1"></i>

                Changer la photo

            </label>

            <input
                type="file"
                id="avatar"
                name="avatar"
                class="d-none"
                accept="image/*"
                onchange="document.getElementById('avatarPreview').src = URL.createObjectURL(this.files[0])">

        </div>

        @error('avatar')

            <div class="text-danger small mt-2">

                {{ $message }}

            </div>

        @enderror

    </div>

    <div class="row g-3">

        <div class="col-md-6">

            <label for="name" class="form-label fw-semibold">

                Nom complet

            </label>

            <input
                id="name"
                name="name"
                type="text"
                class="form-control profile-input @error('name') is-invalid @enderror"
                value="{{ old('name', $user->name) }}"
                required
                autofocus>

            @error('name')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>

        <div class="col-md-6">

            <label for="email" class="form-label fw-semibold">

                Adresse email

            </label>

            <input
                id="email"
                name="email"
                type="email"
                class="form-control profile-input @error('email') is-invalid @enderror"
                value="{{ old('email', $user->email) }}"
                required>

            @error('email')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>

        <div class="col-md-6">

            <label for="phone" class="form-label fw-semibold">

                Téléphone

            </label>

            <input
                id="phone"
                name="phone"
                type="text"
                class="form-control profile-input @error('phone') is-invalid @enderror"
                value="{{ old('phone', $user->phone) }}">

            @error('phone')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>


        <div class="col-md-6">

            <label for="birth_date" class="form-label fw-semibold">

                Date de naissance

            </label>

            <input
                id="birth_date"
                name="birth_date"
                type="date"
                class="form-control profile-input @error('birth_date') is-invalid @enderror"
                value="{{ old('birth_date', $user->birth_date) }}">

            @error('birth_date')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>


        <div class="col-md-6">

            <label for="gender" class="form-label fw-semibold">

                Sexe

            </label>

            <select
                id="gender"
                name="gender"
                class="form-select profile-input @error('gender') is-invalid @enderror">

                <option value="">
                    Sélectionner
                </option>

                <option value="Homme"
                    @selected(old('gender', $user->gender) === 'Homme')>
                    Homme
                </option>

                <option value="Femme"
                    @selected(old('gender', $user->gender) === 'Femme')>
                    Femme
                </option>

            </select>

            @error('gender')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>


        <div class="col-md-6">

            <label for="address" class="form-label fw-semibold">

                Adresse

            </label>

            <input
                id="address"
                name="address"
                type="text"
                class="form-control profile-input @error('address') is-invalid @enderror"
                value="{{ old('address', $user->address) }}">

            @error('address')

                <div class="invalid-feedback">

                    {{ $message }}

                </div>

            @enderror

        </div>


    </div>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())

        <div class="verification-box mt-4">

            <p class="small mb-2">

                <i class="bi bi-envelope-exclamation me-1"></i>

                Votre adresse email n'est pas encore vérifiée.

            </p>

            <button
                form="send-verification"
                class="btn btn-link btn-sm p-0 verification-link">

                Renvoyer l'email de vérification

            </button>


            @if (session('status') === 'verification-link-sent')

                <div class="small text-success mt-2">

                    <i class="bi bi-check-circle me-1"></i>

                    Un nouveau lien de vérification a été envoyé.

                </div>

            @endif

        </div>

    @endif


    <div class="d-flex align-items-center gap-3 mt-4">


        <button type="submit" class="btn btn-save-profile">

            <i class="bi bi-check-lg me-1"></i>

            Enregistrer

        </button>


        @if (session('status') === 'profile-updated')

            <span class="profile-saved-message">

                <i class="bi bi-check-circle-fill me-1"></i>

                Enregistré.

            </span>

        @endif


    </div>


</form>
<style>
/* ==============================
   FORMULAIRE INFORMATIONS PROFIL
============================== */

.profile-avatar-edit{
    width:120px;
    height:120px;
    object-fit:cover;
    border-radius:50%;
    border:3px solid var(--gold-light);
}

.btn-outline-gold{
    border:1px solid var(--gold);
    color:var(--emerald);
    font-weight:600;
    border-radius:10px;
    padding:.45rem 1rem;
}

.btn-outline-gold:hover{
    background:var(--gold);
    color:#1C2420;
}

.profile-input{
    border:1px solid var(--line);
    border-radius:10px;
    padding:.65rem .9rem;
    color:var(--text);
}

.profile-input:focus{
    border-color:var(--gold);
    box-shadow:0 0 0 .15rem rgba(201,162,39,.2);
}

.form-label{
    color:var(--text);
    font-size:.88rem;
}

.verification-box{
    background:var(--porcelain);
    border:1px solid var(--line);
    border-radius:12px;
    padding:15px;
    color:var(--text-muted);
}

.verification-link{
    color:var(--emerald);
    font-weight:600;
    text-decoration:none;
}

.verification-link:hover{
    color:var(--gold);
}

.btn-save-profile{
    background:var(--emerald);
    color:white;
    border:none;
    border-radius:10px;
    padding:.6rem 1.4rem;
    font-weight:600;
}

.btn-save-profile:hover{
    background:var(--emerald-2);
    color:white;
}

.profile-saved-message{
    color:#2E4F3F;
    font-size:.88rem;
    font-weight:600;
}
</style>

