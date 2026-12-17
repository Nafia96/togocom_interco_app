@extends('template.principal_tamplate2')

@section('title', 'Launchpad')

@section('content')
    <style>
        .launchpad-page {
            width: min(100%, 1500px);
            margin: 0 auto;
            padding: clamp(1rem, 3vw, 2.5rem);
        }

        .launchpad-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2rem;
            margin-bottom: clamp(2rem, 4vw, 3rem);
            padding: clamp(1.5rem, 4vw, 3rem);
            overflow: hidden;
            color: #fff;
            background: linear-gradient(120deg, #133272 0%, #1c4385 100%);
            border-bottom: 6px solid #ffd100;
            border-radius: 1.25rem;
            box-shadow: 0 14px 34px rgba(19, 50, 114, .18);
        }

        .launchpad-hero-copy {
            max-width: 720px;
        }

        .launchpad-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            margin-bottom: .85rem;
            color: #ffd100;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .launchpad-hero h1 {
            margin: 0 0 .75rem;
            color: #fff;
            font-size: clamp(1.8rem, 4vw, 3rem);
            font-weight: 750;
            line-height: 1.12;
        }

        .launchpad-hero-description {
            max-width: 620px;
            margin: 0;
            color: rgba(255, 255, 255, .82);
            font-size: clamp(.95rem, 1.5vw, 1.08rem);
            line-height: 1.65;
        }

        .launchpad-logo-frame {
            display: grid;
            width: clamp(7rem, 15vw, 10.5rem);
            height: clamp(7rem, 15vw, 10.5rem);
            flex: 0 0 auto;
            place-items: center;
            padding: .8rem;
            background: #fff;
            border: 4px solid #ffd100;
            border-radius: 1.5rem;
            box-shadow: 0 10px 24px rgba(0, 0, 0, .14);
        }

        .launchpad-logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .launchpad-section-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .launchpad-section-heading h2 {
            margin: 0 0 .3rem;
            color: #133272;
            font-size: clamp(1.2rem, 2vw, 1.5rem);
            font-weight: 700;
        }

        .launchpad-section-heading p {
            margin: 0;
            color: #6b7890;
            font-size: .93rem;
        }

        .launchpad-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 270px), 1fr));
            gap: 1.1rem;
        }

        .launchpad-card {
            --launchpad-accent: #133272;
            position: relative;
            display: flex;
            min-width: 0;
            min-height: 245px;
            flex-direction: column;
            padding: 1.35rem;
            overflow: hidden;
            color: #25334b;
            text-decoration: none !important;
            background: #fff;
            border: 1px solid #e7ebf2;
            border-top: 4px solid var(--launchpad-accent);
            border-radius: 1rem;
            box-shadow: 0 6px 20px rgba(22, 43, 82, .06);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .launchpad-card:hover,
        .launchpad-card:focus-visible {
            color: #25334b;
            transform: translateY(-5px);
            border-color: #d7dfed;
            box-shadow: 0 14px 30px rgba(19, 50, 114, .13);
            outline: none;
        }

        .launchpad-card--national,
        .launchpad-card--billing {
            --launchpad-accent: #d7ad00;
        }

        .launchpad-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: 1.35rem;
        }

        .launchpad-card-icon {
            display: grid;
            width: 3.25rem;
            height: 3.25rem;
            flex: 0 0 3.25rem;
            place-items: center;
            color: #133272;
            background: #fff5c7;
            border-radius: 1rem;
            font-size: 1.25rem;
        }

        .launchpad-card--national .launchpad-card-icon,
        .launchpad-card--billing .launchpad-card-icon {
            color: #133272;
            background: #fff1a8;
        }

        .launchpad-card-category {
            padding: .38rem .65rem;
            color: #133272;
            background: #edf2fb;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .07em;
            text-transform: uppercase;
        }

        .launchpad-card--national .launchpad-card-category,
        .launchpad-card--billing .launchpad-card-category {
            background: #fff5c7;
        }

        .launchpad-card h3 {
            margin: 0 0 .6rem;
            color: #133272;
            font-size: 1.18rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .launchpad-card-description {
            margin: 0 0 1.25rem;
            color: #6b7890;
            font-size: .9rem;
            line-height: 1.55;
        }

        .launchpad-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-top: auto;
            padding-top: .9rem;
            border-top: 1px solid #edf0f5;
        }

        .launchpad-card-meta {
            color: #52617a;
            font-size: .8rem;
            font-weight: 600;
        }

        .launchpad-card-meta strong {
            color: #133272;
        }

        .launchpad-card-arrow {
            display: grid;
            width: 2rem;
            height: 2rem;
            flex: 0 0 2rem;
            place-items: center;
            color: #133272;
            background: #fff5c7;
            border-radius: 50%;
            transition: transform .2s ease, background .2s ease;
        }

        .launchpad-card:hover .launchpad-card-arrow,
        .launchpad-card:focus-visible .launchpad-card-arrow {
            transform: translateX(3px);
            background: #ffd100;
        }

        @media (max-width: 575.98px) {
            .launchpad-page {
                padding: 1rem;
            }

            .launchpad-hero {
                align-items: flex-start;
                gap: 1rem;
                padding: 1.35rem;
                border-radius: 1rem;
            }

            .launchpad-logo-frame {
                width: 4.5rem;
                height: 4.5rem;
                padding: .35rem;
                border-width: 3px;
                border-radius: .9rem;
            }

            .launchpad-hero-description {
                font-size: .9rem;
            }

            .launchpad-section-heading {
                align-items: flex-start;
            }

            .launchpad-card {
                min-height: 220px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .launchpad-card,
            .launchpad-card-arrow {
                transition: none;
            }

            .launchpad-card:hover,
            .launchpad-card:focus-visible {
                transform: none;
            }
        }
    </style>

    <main class="launchpad-page">
        <header class="launchpad-hero">
            <div class="launchpad-hero-copy">
                <div class="launchpad-eyebrow">
                    <i class="fas fa-network-wired" aria-hidden="true"></i>
                    <span>Plateforme YAS · Interconnexion</span>
                </div>
                <h1>Bienvenue sur votre espace de pilotage</h1>
                <p class="launchpad-hero-description">
                    Retrouvez en un seul endroit les outils de suivi des interconnexions, de facturation et des services roaming.
                </p>
            </div>
            <div class="launchpad-logo-frame">
                <img class="launchpad-logo" src="{{ asset('assets/img/logo.png') }}" alt="Logo YAS">
            </div>
        </header>

        <section aria-labelledby="launchpad-spaces-title">
            <div class="launchpad-section-heading">
                <div>
                    <h2 id="launchpad-spaces-title">Vos espaces de travail</h2>
                    <p>Sélectionnez un espace pour accéder à ses tableaux et fonctionnalités.</p>
                </div>
            </div>

            <div class="launchpad-grid">
                <a class="launchpad-card" href="{{ url('/dashboard') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-globe-africa" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">International</span>
                    </div>
                    <h3>Interconnexions internationales</h3>
                    <p class="launchpad-card-description">Consultez les activités et le suivi des opérateurs internationaux.</p>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta"><strong>{{ number_format($operators, 0, ',', ' ') }}</strong> opérateurs</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card launchpad-card--national" href="{{ url('/national') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-broadcast-tower" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">National</span>
                    </div>
                    <h3>Interconnexions nationales</h3>
                    <p class="launchpad-card-description">Suivez les mesures de trafic entre Togotelecom, Togocel et Moov.</p>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta"><strong>3</strong> opérateurs nationaux</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card launchpad-card--billing" href="{{ url('/billingp') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">Analyse & finances</span>
                    </div>
                    <h3>Complétion et facturation</h3>
                    <p class="launchpad-card-description">Accédez aux analyses de complétion et aux tableaux de facturation.</p>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta">Trafic · Factures · KPI</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card" href="{{ url('/roaming') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-globe" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">Services</span>
                    </div>
                    <h3>Roaming</h3>
                    <p class="launchpad-card-description">Consultez les services roaming et les informations liées aux partenaires.</p>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta">Services internationaux</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card" href="{{ route('kpi.cout-carrier') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">Pilotage</span>
                    </div>
                    <h3>Coûts et suivi opérationnel</h3>
                    <p class="launchpad-card-description">Retrouvez les coûts transporteurs, les ouvertures roaming et les SIM de test.</p>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta">Coûts · Ouvertures · SIM</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </section>
    </main>
@endsection
