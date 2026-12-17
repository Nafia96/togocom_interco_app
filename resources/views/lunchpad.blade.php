@extends('template.principal_tamplate2')

@section('title', 'Launchpad')

@section('content')
    <style>
        .main-content.main-content-launchpad {
            padding: 0;
            background: #f5f7fb !important;
        }

        .main-footer.main-footer-launchpad {
            margin-top: 2rem;
            padding: 1rem clamp(1rem, 3vw, 2.5rem);
            color: #fff;
            background: linear-gradient(110deg, #133272 0%, #1c4385 100%) !important;
            border-top: 4px solid #ffd100;
            box-shadow: 0 -6px 20px rgba(19, 50, 114, .08);
        }

        .main-footer-launchpad .simple-footer {
            margin: 0;
        }

        .main-footer-launchpad .simple-footer a {
            color: #ffd100 !important;
            font-size: .75rem;
            letter-spacing: .06em;
        }

        .launchpad-page {
            box-sizing: border-box;
            width: min(100%, 1500px);
            margin: 0 auto;
            padding: 0 clamp(1rem, 3vw, 2.5rem) 2.5rem;
        }

        .launchpad-hero {
            position: sticky;
            top: 0;
            z-index: 890;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2rem;
            margin-bottom: clamp(1rem, 2vw, 1.5rem);
            padding: .8rem clamp(1rem, 2.5vw, 1.8rem);
            overflow: hidden;
            color: #fff;
            background: linear-gradient(120deg, #133272 0%, #1c4385 100%);
            border-bottom: 4px solid #ffd100;
            border-radius: 0 0 1rem 1rem;
            box-shadow: 0 8px 22px rgba(19, 50, 114, .14);
        }

        .launchpad-hero-copy {
            max-width: 720px;
        }

        .launchpad-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            margin-bottom: .35rem;
            color: #ffd100;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .launchpad-hero h1 {
            margin: 0;
            color: #fff;
            font-size: clamp(1.4rem, 2.5vw, 2rem);
            font-weight: 750;
            line-height: 1.12;
        }

        .launchpad-logo-frame {
            display: grid;
            width: clamp(4rem, 7vw, 5rem);
            height: clamp(4rem, 7vw, 5rem);
            flex: 0 0 auto;
            place-items: center;
            padding: .45rem;
            background: #fff;
            border: 3px solid #ffd100;
            border-radius: 1rem;
            box-shadow: 0 6px 16px rgba(0, 0, 0, .14);
        }

        .launchpad-logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .launchpad-logout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            padding: .65rem .9rem;
            color: #133272 !important;
            background: #ffd100;
            border: 1px solid #ffd100;
            border-radius: .65rem;
            font-size: .85rem;
            font-weight: 700;
            text-decoration: none !important;
            white-space: nowrap;
            transition: background .18s ease, transform .18s ease;
        }

        .launchpad-logout:hover,
        .launchpad-logout:focus-visible {
            color: #133272 !important;
            background: #ffe15a;
            border-color: #ffe15a;
            transform: translateY(-1px);
            outline: 2px solid rgba(255, 209, 0, .35);
            outline-offset: 3px;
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

        .launchpad-section-heading h2::after {
            display: block;
            width: 2.4rem;
            height: 3px;
            margin-top: .45rem;
            background: #ffd100;
            border-radius: 999px;
            content: "";
        }

        .launchpad-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.1rem;
        }

        .launchpad-card {
            --launchpad-accent: #133272;
            --launchpad-glow: rgba(19, 50, 114, .08);
            --launchpad-surface: #f8faff;
            --launchpad-icon-bg: #133272;
            --launchpad-icon-color: #ffd100;
            --launchpad-category-bg: #edf2fb;
            position: relative;
            display: flex;
            min-width: 0;
            min-height: 200px;
            flex-direction: column;
            padding: 1.15rem;
            overflow: hidden;
            color: #25334b;
            text-decoration: none !important;
            background: radial-gradient(circle at 100% 0, var(--launchpad-glow), transparent 42%),
                linear-gradient(145deg, #fff 20%, var(--launchpad-surface) 100%);
            border: 1px solid rgba(19, 50, 114, .12);
            border-top: 4px solid var(--launchpad-accent);
            border-radius: 1rem;
            box-shadow: 0 6px 20px rgba(22, 43, 82, .06);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease, background-color .2s ease;
        }

        .launchpad-card:hover,
        .launchpad-card:focus-visible {
            color: #25334b;
            transform: translateY(-5px);
            border-color: rgba(19, 50, 114, .2);
            border-top-color: var(--launchpad-accent);
            box-shadow: 0 14px 30px rgba(19, 50, 114, .14), 0 4px 0 rgba(255, 209, 0, .35);
            outline: none;
        }

        .launchpad-card:focus-visible {
            outline: 3px solid #ffd100;
            outline-offset: 3px;
        }

        .launchpad-card--gold {
            --launchpad-accent: #ffd100;
            --launchpad-glow: rgba(255, 209, 0, .18);
            --launchpad-surface: #fffdf3;
            --launchpad-icon-bg: #ffd100;
            --launchpad-icon-color: #133272;
            --launchpad-category-bg: #fff5c7;
        }

        .launchpad-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: 1rem;
        }

        .launchpad-card-icon {
            display: grid;
            width: 3.25rem;
            height: 3.25rem;
            flex: 0 0 3.25rem;
            place-items: center;
            color: var(--launchpad-icon-color);
            background: var(--launchpad-icon-bg);
            border-radius: 1rem;
            font-size: 1.25rem;
            box-shadow: 0 5px 12px rgba(19, 50, 114, .12);
        }

        .launchpad-card-category {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .38rem .65rem;
            color: #133272;
            background: var(--launchpad-category-bg);
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .07em;
            text-transform: uppercase;
        }

        .launchpad-card-category::before {
            width: .38rem;
            height: .38rem;
            flex: 0 0 .38rem;
            background: var(--launchpad-accent);
            border-radius: 50%;
            content: "";
        }

        .launchpad-card h3 {
            margin: 0 0 .6rem;
            color: #133272;
            font-size: 1.18rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .launchpad-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-top: auto;
            padding-top: .9rem;
            border-top: 1px solid rgba(19, 50, 114, .1);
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
            color: #ffd100;
            background: #133272;
            border-radius: 50%;
            transition: transform .2s ease, background .2s ease;
        }

        .launchpad-card:hover .launchpad-card-arrow,
        .launchpad-card:focus-visible .launchpad-card-arrow {
            transform: translateX(3px);
            background: #ffd100;
            color: #133272;
        }

        @media (max-width: 900px) {
            .launchpad-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 575.98px) {
            .launchpad-page {
                padding: 0 .75rem 1.5rem;
            }

            .launchpad-hero {
                gap: .6rem;
                padding: .7rem .85rem;
                border-radius: 0 0 .75rem .75rem;
            }

            .launchpad-logo-frame {
                width: 3.25rem;
                height: 3.25rem;
                padding: .25rem;
                border-width: 2px;
                border-radius: .7rem;
            }

            .launchpad-logout {
                padding: .5rem .6rem;
                font-size: .76rem;
            }

            .launchpad-section-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .launchpad-section-heading .launchpad-logout {
                align-self: flex-end;
            }

            .launchpad-grid {
                grid-template-columns: 1fr;
            }

            .launchpad-card {
                min-height: 185px;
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
                    <span>Plateforme YAS · Interconnexion &amp; Roaming</span>
                </div>
                <h1>Bienvenue sur le Launchpad</h1>
            </div>
            <div class="launchpad-logo-frame">
                <img class="launchpad-logo" src="{{ asset('assets/img/logo.png') }}" alt="Logo YAS">
            </div>
        </header>

        <section aria-labelledby="launchpad-spaces-title">
            <div class="launchpad-section-heading">
                <h2 id="launchpad-spaces-title">Vos espaces de travail</h2>
                <a class="launchpad-logout" href="{{ url('/logout') }}" aria-label="Déconnexion">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                    <span>Déconnexion</span>
                </a>
            </div>

            <div class="launchpad-grid">
                <a class="launchpad-card" href="{{ url('/dashboard') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-globe-africa" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">International</span>
                    </div>
                    <h3>Interconnexions internationales</h3>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta"><strong>{{ number_format($operators, 0, ',', ' ') }}</strong> opérateurs</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card launchpad-card--gold" href="{{ url('/national') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-broadcast-tower" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">National</span>
                    </div>
                    <h3>Interconnexions nationales</h3>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta"><strong>3</strong> opérateurs nationaux</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card" href="{{ url('/billingp') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">Analyse & finances</span>
                    </div>
                    <h3>Completion &amp; Statistics</h3>
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta">Trafic · Factures · KPI</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <a class="launchpad-card launchpad-card--gold" href="{{ url('/roaming') }}">
                    <div class="launchpad-card-top">
                        <span class="launchpad-card-icon"><i class="fas fa-globe" aria-hidden="true"></i></span>
                        <span class="launchpad-card-category">Services</span>
                    </div>
                    <h3>Roaming</h3>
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
                    <div class="launchpad-card-footer">
                        <span class="launchpad-card-meta">Coûts · Ouvertures · SIM</span>
                        <span class="launchpad-card-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </section>
    </main>
@endsection
