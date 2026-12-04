<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Portail immobilier'))</title>

    @vite(['resources/css/public.css', 'resources/js/public.js'])

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <style>
        :root{
            --navy:#0B1F33;
            --navy-soft:#163A5F;
            --navy-muted:#2A4A6E;
            --ivory:#F7F5F0;
            --white:#FFFFFF;
            --gold:#C9A45C;
            --gold-light:#E8D5B5;
            --text:#0B1F33;
            --text-muted:#6B7A8C;
            --text-light:#9AA5B1;
            --border:#E8E4DC;
            --shadow:0 10px 40px rgba(11,31,51,0.08);
            --shadow-sm:0 4px 16px rgba(11,31,51,0.05);
            --radius:4px;
            --radius-lg:8px;
            --radius-xl:16px;
            --font-body:'Inter', system-ui, -apple-system, sans-serif;
            --font-display:'Playfair Display', Georgia, serif;
            --transition:all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        *, *::before, *::after{ box-sizing:border-box; }
        html{ scroll-behavior:smooth; }
        body{
            font-family:var(--font-body);
            background:var(--ivory);
            color:var(--text);
            font-size:0.95rem;
            line-height:1.65;
            -webkit-font-smoothing:antialiased;
        }

        h1, h2, h3, h4, h5, h6, .display-title{
            font-family:var(--font-display);
            font-weight:500;
            line-height:1.2;
            letter-spacing:-0.01em;
            color:var(--navy);
        }

        .text-gold{ color:var(--gold) !important; }
        .text-navy{ color:var(--navy) !important; }
        .text-muted-custom{ color:var(--text-muted) !important; }
        .bg-navy{ background:var(--navy) !important; }
        .bg-ivory{ background:var(--ivory) !important; }
        .bg-white-custom{ background:var(--white) !important; }

        /* Header */
        .public-header{
            background:var(--white);
            border-bottom:1px solid var(--border);
            position:sticky;
            top:0;
            z-index:1030;
            transition:var(--transition);
        }

        .public-brand{
            font-family:var(--font-display);
            font-weight:600;
            font-size:1.35rem;
            color:var(--navy);
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            gap:0.5rem;
        }
        .public-brand:hover{ color:var(--navy-soft); }
        .brand-mark{
            width:32px; height:32px;
            background:var(--navy);
            color:var(--gold);
            display:inline-flex; align-items:center; justify-content:center;
            border-radius:var(--radius);
            font-size:1.1rem;
        }

        .public-nav .nav-link{
            font-weight:500;
            font-size:0.9rem;
            color:var(--text-muted);
            padding:0.75rem 1rem;
            position:relative;
        }
        .public-nav .nav-link::after{
            content:''; position:absolute; bottom:0.4rem; left:1rem; right:1rem;
            height:1px; background:var(--gold); transform:scaleX(0); transition:var(--transition);
        }
        .public-nav .nav-link:hover,
        .public-nav .nav-link.active{
            color:var(--navy);
        }
        .public-nav .nav-link:hover::after,
        .public-nav .nav-link.active::after{
            transform:scaleX(1);
        }

        .btn-gold{
            background:var(--gold);
            color:var(--navy);
            border:1px solid var(--gold);
            font-weight:600;
            font-size:0.85rem;
            padding:0.65rem 1.4rem;
            border-radius:var(--radius);
            transition:var(--transition);
            display:inline-flex; align-items:center; gap:0.4rem;
        }
        .btn-gold:hover{
            background:var(--navy);
            color:var(--gold-light);
            border-color:var(--navy);
        }
        .btn-navy{
            background:var(--navy);
            color:var(--white);
            border:1px solid var(--navy);
            font-weight:500;
            font-size:0.85rem;
            padding:0.65rem 1.4rem;
            border-radius:var(--radius);
            transition:var(--transition);
            display:inline-flex; align-items:center; gap:0.4rem;
        }
        .btn-navy:hover{
            background:var(--navy-soft);
            border-color:var(--navy-soft);
        }
        .btn-outline-navy{
            background:transparent;
            color:var(--navy);
            border:1px solid var(--navy);
            font-weight:500;
            font-size:0.85rem;
            padding:0.65rem 1.4rem;
            border-radius:var(--radius);
            transition:var(--transition);
        }
        .btn-outline-navy:hover{
            background:var(--navy);
            color:var(--white);
        }
        .btn-outline-gold{
            background:transparent;
            color:var(--gold);
            border:1px solid var(--gold);
            font-weight:500;
            font-size:0.85rem;
            padding:0.65rem 1.4rem;
            border-radius:var(--radius);
            transition:var(--transition);
        }
        .btn-outline-gold:hover{
            background:var(--gold);
            color:var(--navy);
        }

        /* Hero */
        .hero-section{
            position:relative;
            min-height:85vh;
            max-height:900px;
            display:flex; align-items:flex-end;
            background:var(--navy) url('https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1920&q=80') center/cover no-repeat;
            color:var(--white);
            overflow:hidden;
        }
        .hero-section::before{
            content:''; position:absolute; inset:0;
            background:linear-gradient(180deg, rgba(11,31,51,0.35) 0%, rgba(11,31,51,0.75) 100%);
        }
        .hero-section .container{ position:relative; z-index:2; }
        .hero-subtitle{
            font-family:var(--font-display);
            font-size:1.1rem;
            color:var(--gold-light);
            font-style:italic;
        }
        .hero-title{
            font-size:clamp(2.5rem, 5vw, 4.5rem);
            font-weight:500;
            color:var(--white);
            max-width:800px;
            margin-bottom:1.5rem;
        }
        .hero-lead{
            font-size:1.05rem;
            color:rgba(255,255,255,0.85);
            max-width:600px;
            margin-bottom:2rem;
        }

        /* Floating search bar */
        .search-bar{
            background:var(--white);
            border-radius:var(--radius-lg);
            box-shadow:var(--shadow);
            padding:1rem;
            margin-bottom:-3rem;
            position:relative; z-index:10;
        }
        .search-bar .form-control,
        .search-bar .form-select{
            border:1px solid var(--border);
            border-radius:var(--radius);
            font-size:0.9rem;
            padding:0.75rem 1rem;
            background:var(--ivory);
        }
        .search-bar .form-control:focus,
        .search-bar .form-select:focus{
            border-color:var(--gold);
            box-shadow:0 0 0 3px rgba(201,164,92,0.12);
        }

        /* Section styling */
        .section-spacer{ padding:5rem 0; }
        .section-label{
            font-family:var(--font-display);
            font-size:0.95rem;
            color:var(--gold);
            font-style:italic;
            margin-bottom:0.5rem;
        }
        .section-title{
            font-size:clamp(1.8rem, 3vw, 2.6rem);
            font-weight:500;
            color:var(--navy);
            margin-bottom:0.75rem;
        }
        .section-lead{
            color:var(--text-muted);
            max-width:600px;
            font-size:0.95rem;
        }
        .section-header{ margin-bottom:3rem; }

        /* Cards premium */
        .card-premium{
            background:var(--white);
            border:1px solid var(--border);
            border-radius:var(--radius-lg);
            overflow:hidden;
            transition:var(--transition);
            height:100%;
            display:flex; flex-direction:column;
        }
        .card-premium:hover{
            border-color:var(--gold-light);
            box-shadow:var(--shadow);
            transform:translateY(-4px);
        }
        .card-premium .card-image{
            position:relative;
            height:260px;
            overflow:hidden;
            background:var(--ivory);
        }
        .card-premium .card-image img{
            width:100%; height:100%; object-fit:cover;
            transition:var(--transition);
        }
        .card-premium:hover .card-image img{ transform:scale(1.06); }
        .card-premium .card-image-placeholder{
            width:100%; height:100%;
            display:flex; align-items:center; justify-content:center;
            color:var(--text-light); font-size:2.5rem; background:var(--ivory);
        }
        .card-premium .card-badge{
            position:absolute; top:1rem; left:1rem;
            background:var(--white); color:var(--navy);
            font-size:0.75rem; font-weight:600; text-transform:uppercase; letter-spacing:0.05em;
            padding:0.35rem 0.75rem; border-radius:var(--radius);
            box-shadow:var(--shadow-sm);
        }
        .card-premium .card-badge.gold{ background:var(--gold); color:var(--navy); }
        .card-premium .card-body{
            padding:1.5rem;
            flex:1; display:flex; flex-direction:column;
        }
        .card-premium .card-meta{
            font-size:0.85rem; color:var(--text-muted);
            margin-bottom:0.75rem;
            display:flex; align-items:center; gap:0.5rem;
        }
        .card-premium .card-title{
            font-family:var(--font-display);
            font-size:1.25rem; font-weight:500;
            color:var(--navy); margin-bottom:0.5rem;
            line-height:1.3;
        }
        .card-premium .card-text{
            font-size:0.9rem; color:var(--text-muted);
            line-height:1.6;
            margin-bottom:1.25rem;
        }
        .card-premium .card-price{
            font-family:var(--font-display);
            font-size:1.4rem; font-weight:600;
            color:var(--navy);
            margin-top:auto;
            padding-top:1rem;
            border-top:1px solid var(--border);
        }
        .card-premium .card-price small{
            font-family:var(--font-body);
            font-size:0.75rem; font-weight:400;
            color:var(--text-muted); display:block;
        }

        /* Detail page */
        .detail-hero{
            position:relative;
            min-height:55vh;
            background:var(--navy) center/cover no-repeat;
            color:var(--white);
            display:flex; align-items:flex-end;
        }
        .detail-hero::before{
            content:''; position:absolute; inset:0;
            background:linear-gradient(180deg, rgba(11,31,51,0.25) 0%, rgba(11,31,51,0.8) 100%);
        }
        .detail-hero .container{ position:relative; z-index:2; }
        .detail-hero h1{ color:var(--white); font-size:clamp(2rem, 4vw, 3.5rem); }

        .detail-panel{
            background:var(--white);
            border:1px solid var(--border);
            border-radius:var(--radius-lg);
            padding:2rem;
            margin-bottom:1.5rem;
        }
        .detail-panel .panel-title{
            font-family:var(--font-display);
            font-size:1.4rem; color:var(--navy);
            margin-bottom:1.25rem;
        }
        .detail-price{
            font-family:var(--font-display);
            font-size:2rem; font-weight:600;
            color:var(--navy);
        }
        .detail-price small{
            font-family:var(--font-body);
            font-size:0.8rem; color:var(--text-muted); display:block; font-weight:400;
        }
        .detail-info-list dt{
            font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em;
            color:var(--text-muted); margin-bottom:0.25rem;
        }
        .detail-info-list dd{
            font-weight:500; color:var(--navy); margin-bottom:0.85rem;
        }
        .detail-info-list dd:last-child{ margin-bottom:0; }

        .feature-grid .feature-item{
            background:var(--ivory);
            border:1px solid var(--border);
            border-radius:var(--radius);
            padding:1rem 1.25rem;
        }
        .feature-grid .feature-label{
            font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em;
            color:var(--text-muted); margin-bottom:0.2rem;
        }
        .feature-grid .feature-value{
            font-weight:600; color:var(--navy); font-size:1rem;
        }

        .gallery-main{
            height:420px; border-radius:var(--radius-lg); overflow:hidden; background:var(--ivory);
        }
        .gallery-main img{ width:100%; height:100%; object-fit:cover; }
        .gallery-thumb{
            height:100px; border-radius:var(--radius); overflow:hidden; background:var(--ivory);
        }
        .gallery-thumb img{ width:100%; height:100%; object-fit:cover; }

        /* Agency, stats, testimonials, contact */
        .agency-section{ background:var(--white); }
        .stat-item .stat-number{
            font-family:var(--font-display);
            font-size:2.5rem; font-weight:600; color:var(--navy);
        }
        .stat-item .stat-label{
            font-size:0.85rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em;
        }
        .testimonial-card{
            background:var(--white); border:1px solid var(--border); border-radius:var(--radius-lg);
            padding:2rem; height:100%;
        }
        .testimonial-card .quote{
            font-family:var(--font-display); font-size:1.15rem; font-style:italic; color:var(--navy);
            margin-bottom:1.25rem;
        }
        .contact-section{ background:var(--navy); color:var(--white); }
        .contact-section h2{ color:var(--white); }
        .contact-section .form-control{
            background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2);
            color:var(--white); border-radius:var(--radius); padding:0.75rem 1rem;
        }
        .contact-section .form-control::placeholder{ color:var(--text-light); }
        .contact-section .form-control:focus{
            background:rgba(255,255,255,0.12); border-color:var(--gold); box-shadow:none; color:var(--white);
        }
        .contact-section .form-label{ color:var(--gold-light); font-size:0.85rem; }

        /* Footer */
        .public-footer{
            background:var(--navy); color:var(--text-light);
            padding:4rem 0 1.5rem;
            font-size:0.9rem;
        }
        .public-footer h6{
            font-family:var(--font-body); font-weight:600;
            font-size:0.8rem; text-transform:uppercase; letter-spacing:0.1em;
            color:var(--gold); margin-bottom:1.25rem;
        }
        .public-footer a{ color:var(--text-light); text-decoration:none; transition:var(--transition); }
        .public-footer a:hover{ color:var(--white); }
        .public-footer .brand-footer{
            font-family:var(--font-display); font-size:1.5rem; color:var(--white); text-decoration:none;
            display:inline-flex; align-items:center; gap:0.5rem; margin-bottom:1rem;
        }
        .footer-divider{
            border-color:rgba(255,255,255,0.1); margin:2.5rem 0 1.5rem;
        }

        /* Utilities */
        .gold-line{
            width:50px; height:2px; background:var(--gold); margin-bottom:1.25rem;
        }
        .empty-state{ text-align:center; padding:4rem 1rem; color:var(--text-muted); }
        .empty-state i{ font-size:2.5rem; color:var(--text-light); margin-bottom:1rem; }

        /* Responsive */
        @media (max-width:991.98px){
            .hero-section{ min-height:70vh; }
            .hero-title{ font-size:2.25rem; }
            .section-spacer{ padding:3.5rem 0; }
            .search-bar{ margin-bottom:-2rem; padding:0.75rem; }
            .card-premium .card-image{ height:220px; }
            .gallery-main{ height:300px; }
        }
        @media (max-width:575.98px){
            .hero-title{ font-size:2rem; }
            .section-title{ font-size:1.6rem; }
            .detail-panel{ padding:1.25rem; }
            .detail-price{ font-size:1.5rem; }
        }
    </style>
</head>
<body>

    <header class="public-header">
        <div class="container">
            <nav class="navbar navbar-expand-lg px-0 py-3">
                <a class="public-brand" href="{{ route('public.home') }}">
                    <span class="brand-mark"><i class="ri-building-2-line"></i></span>
                    {{ setting('site_name') ?: config('app.name', 'CRM Immobilier') }}
                </a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Menu">
                    <i class="ri-menu-3-line fs-4 text-navy"></i>
                </button>
                <div class="collapse navbar-collapse" id="publicNav">
                    <ul class="navbar-nav public-nav ms-auto align-items-lg-center">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('public.home') ? 'active' : '' }}" href="{{ route('public.home') }}">Accueil</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('public.projects.*') ? 'active' : '' }}" href="{{ route('public.projects.index') }}">Projets</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('public.properties.*') ? 'active' : '' }}" href="{{ route('public.properties.index') }}">Biens</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('public.about') ? 'active' : '' }}" href="{{ route('public.about') }}">À propos</a>
                        </li>
                        <li class="nav-item ms-lg-4 mt-3 mt-lg-0">
                            <a class="btn btn-gold" href="{{ route('login') }}">
                                <i class="ri-user-line"></i>Espace client
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>

    <main>
        @if(session('success'))
            <div class="container mt-4">
                <div class="alert alert-success alert-dismissible fade show rounded-2 shadow-sm border-0" role="alert">
                    <i class="ri-checkbox-circle-line me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="container mt-4">
                <div class="alert alert-danger alert-dismissible fade show rounded-2 shadow-sm border-0" role="alert">
                    <div class="d-flex align-items-center mb-2">
                        <i class="ri-error-warning-line me-2 fs-5"></i>
                        <strong>Veuillez corriger les erreurs ci-dessous :</strong>
                    </div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="public-footer">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <a class="brand-footer" href="{{ route('public.home') }}">
                        <span class="brand-mark"><i class="ri-building-2-line"></i></span>
                        {{ setting('site_name') ?: config('app.name') }}
                    </a>
                    <p class="mb-0">
                        {{ setting('site_name') ?: config('app.name') }} est votre partenaire immobilier de confiance.
                        Découvrez une sélection de projets et de biens choisis avec soin.
                    </p>
                </div>
                <div class="col-lg-2 col-6">
                    <h6>Navigation</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="{{ route('public.home') }}">Accueil</a></li>
                        <li class="mb-2"><a href="{{ route('public.projects.index') }}">Nos projets</a></li>
                        <li class="mb-2"><a href="{{ route('public.properties.index') }}">Nos biens</a></li>
                        <li class="mb-2"><a href="{{ route('public.about') }}">À propos</a></li>
                        <li><a href="{{ route('login') }}">Espace client</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-6">
                    <h6>Contact</h6>
                    @if(setting('site_address'))
                        <p class="mb-2"><i class="ri-map-pin-line me-2"></i>{{ setting('site_address') }}</p>
                    @endif
                    @if(setting('site_phone'))
                        <p class="mb-2"><a href="tel:{{ setting('site_phone') }}"><i class="ri-phone-line me-2"></i>{{ setting('site_phone') }}</a></p>
                    @endif
                    @if(setting('site_email'))
                        <p class="mb-0"><a href="mailto:{{ setting('site_email') }}"><i class="ri-mail-line me-2"></i>{{ setting('site_email') }}</a></p>
                    @endif
                </div>
                <div class="col-lg-3">
                    <h6>Newsletter</h6>
                    <p class="small mb-2">Recevez nos nouveautés et offres exclusives.</p>
                    <form class="d-flex gap-2">
                        <input type="email" class="form-control form-control-sm rounded-2 border-0" placeholder="Votre email" style="background:rgba(255,255,255,0.1); color:#fff;">
                        <button type="button" class="btn btn-gold btn-sm"><i class="ri-send-plane-line"></i></button>
                    </form>
                </div>
            </div>
            <hr class="footer-divider">
            <div class="text-center small" style="color:var(--text-muted);">
                © {{ date('Y') }} {{ setting('site_name') ?: config('app.name') }}. Tous droits réservés.
            </div>
        </div>
    </footer>

    @include('public.components.chatbot-widget')

</body>
</html>
