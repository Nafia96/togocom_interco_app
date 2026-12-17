@extends('template.principal_tamplate3')

@section('title', 'Accueil')

@section('content')

    <style>
        .national-dashboard {
            padding: clamp(1rem, 2.5vw, 2rem);
            background: #f5f7fb;
            border-radius: 1rem;
        }

        .national-dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding: clamp(1.25rem, 3vw, 2rem);
            color: #fff;
            background: linear-gradient(120deg, #133272 0%, #1c4385 100%);
            border-bottom: 5px solid #ffd100;
            border-radius: .9rem;
            box-shadow: 0 8px 22px rgba(19, 50, 114, .16);
        }

        .national-dashboard-header h3 {
            color: #fff;
            font-weight: 700;
            font-size: clamp(1.35rem, 2.5vw, 1.8rem);
        }

        .national-dashboard-eyebrow {
            margin-bottom: .35rem;
            color: #ffd100;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .national-dashboard-description {
            color: rgba(255, 255, 255, .82);
        }

        .national-dashboard-logo-wrap {
            display: grid;
            width: clamp(4.5rem, 10vw, 7rem);
            height: clamp(4.5rem, 10vw, 7rem);
            flex: 0 0 auto;
            place-items: center;
            padding: .5rem;
            background: #fff;
            border: 3px solid #ffd100;
            border-radius: 1rem;
        }

        .national-dashboard-logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .national-dashboard-section + .national-dashboard-section {
            margin-top: 2rem;
        }

        .national-dashboard-section-title {
            display: flex;
            align-items: center;
            gap: .65rem;
            margin-bottom: 1rem;
            color: #27364b;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .national-dashboard-section-title i {
            color: #133272;
        }

        .national-chart-card {
            padding: clamp(1rem, 2vw, 1.5rem);
            background: #fff;
            border: 1px solid #e8edf5;
            border-top: 3px solid #ffd100;
            border-radius: .85rem;
            box-shadow: 0 5px 18px rgba(27, 47, 86, .06);
        }

        .national-chart-container {
            width: 100%;
            min-height: 300px;
        }

        .national-metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 250px), 1fr));
            gap: 1rem;
        }

        .national-metric-card {
            --metric-color: #133272;
            position: relative;
            display: flex;
            min-width: 0;
            min-height: 148px;
            align-items: center;
            gap: 1rem;
            padding: 1.25rem;
            overflow: hidden;
            background: #fff;
            border: 1px solid #e8edf5;
            border-left: 4px solid #ffd100;
            border-radius: .85rem;
            box-shadow: 0 5px 18px rgba(27, 47, 86, .06);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .national-metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 9px 24px rgba(27, 47, 86, .11);
        }

        .national-metric-card--pending {
            border-top: 3px solid #133272;
            background: linear-gradient(135deg, #fff 0%, #fffdf2 100%);
        }

        .national-metric-icon {
            display: grid;
            width: 3rem;
            height: 3rem;
            flex: 0 0 3rem;
            place-items: center;
            color: var(--metric-color);
            background: #edf2f8;
            border-radius: .9rem;
            font-size: 1.15rem;
        }

        .national-metric-content {
            min-width: 0;
        }

        .national-metric-icon { background: #fff5c7; }

        .national-metric-operator {
            margin-bottom: .35rem;
            color: #68758a;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .07em;
            text-transform: uppercase;
        }

        .national-metric-value {
            margin: 0;
            color: #1d2b42;
            font-size: clamp(1.65rem, 3vw, 2.1rem);
            font-weight: 700;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .national-metric-label {
            display: block;
            margin-top: .35rem;
            color: #758197;
            font-size: .85rem;
        }

        @media (max-width: 575.98px) {
            .national-dashboard {
                padding: 1rem;
            }

            .national-dashboard-header {
                margin-bottom: 1.5rem;
            }

            .national-dashboard-header {
                align-items: flex-start;
                gap: .75rem;
            }

            .national-dashboard-logo-wrap {
                width: 4rem;
                height: 4rem;
                border-radius: .75rem;
            }

            .national-dashboard-section + .national-dashboard-section {
                margin-top: 1.5rem;
            }

            .national-metric-card {
                min-height: 124px;
                padding: 1rem;
            }
        }
    </style>

    <section class="section national-dashboard">
        <header class="national-dashboard-header">
            <div>
                <div class="national-dashboard-eyebrow">Interconnexion nationale</div>
                <h3 class="mb-1">Suivi des mesures nationales</h3>
                <p class="national-dashboard-description mb-0">Vue d’ensemble des mesures enregistrées et de leur état de validation.</p>
            </div>
            <div class="national-dashboard-logo-wrap">
                <img class="national-dashboard-logo" src="{{ asset('assets/img/logo.png') }}" alt="Logo YAS">
            </div>
        </header>

        <div class="national-dashboard-section">
            <h5 class="national-dashboard-section-title">
                <i class="fas fa-chart-bar" aria-hidden="true"></i>
                <span>Mesures enregistrées</span>
            </h5>
            <div class="national-metrics-grid">
                @foreach ([
                    'tgt' => ['name' => 'TOGOTELECOM', 'icon' => 'fa-broadcast-tower'],
                    'tgc' => ['name' => 'TOGOCEL', 'icon' => 'fa-drafting-compass'],
                    'mat' => ['name' => 'MOOV', 'icon' => 'fa-signal'],
                ] as $operatorKey => $details)
                    <article class="national-metric-card national-metric-card--{{ $operatorKey }}">
                        <div class="national-metric-icon" aria-hidden="true">
                            <i class="fas {{ $details['icon'] }}"></i>
                        </div>
                        <div class="national-metric-content">
                            <div class="national-metric-operator">{{ $details['name'] }}</div>
                            <p class="national-metric-value">{{ number_format($measureCounts[$operatorKey], 0, ',', ' ') }}</p>
                            <small class="national-metric-label">mesures enregistrées</small>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div class="national-dashboard-section">
            <h5 class="national-dashboard-section-title">
                <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                <span>Suivi des validations</span>
            </h5>
            <div class="national-metrics-grid">
                @foreach ([
                    'tgt' => ['name' => 'TOGOTELECOM', 'icon' => 'fa-broadcast-tower'],
                    'tgc' => ['name' => 'TOGOCEL', 'icon' => 'fa-drafting-compass'],
                    'mat' => ['name' => 'MOOV', 'icon' => 'fa-signal'],
                ] as $operatorKey => $details)
                    <article class="national-metric-card national-metric-card--pending national-metric-card--{{ $operatorKey }}">
                        <div class="national-metric-icon" aria-hidden="true">
                            <i class="fas {{ $details['icon'] }}"></i>
                        </div>
                        <div class="national-metric-content">
                            <div class="national-metric-operator">{{ $details['name'] }}</div>
                            <p class="national-metric-value">{{ number_format($pendingMeasureCounts[$operatorKey], 0, ',', ' ') }}</p>
                            <small class="national-metric-label">mesures à valider</small>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div class="national-dashboard-section">
            <h5 class="national-dashboard-section-title">
                <i class="fas fa-chart-line" aria-hidden="true"></i>
                <span>Évolution mensuelle des mesures — {{ $currentYear }}</span>
            </h5>
            <div class="national-chart-card">
                @if (array_sum($monthlyMeasureCounts['tgt']) + array_sum($monthlyMeasureCounts['tgc']) + array_sum($monthlyMeasureCounts['mat']) === 0)
                    <div class="d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
                        <i class="fas fa-chart-bar mb-3" style="font-size: 2rem;" aria-hidden="true"></i>
                        <p class="mb-1">Aucune mesure enregistrée pour {{ $currentYear }}.</p>
                        <small>Le graphique apparaîtra dès que des mesures seront saisies.</small>
                    </div>
                @else
                    <div id="nationalMeasuresChart" class="national-chart-container"
                        role="img" aria-label="Nombre mensuel de mesures nationales enregistrées par opérateur en {{ $currentYear }}"></div>
                @endif
            </div>
        </div>
    </section>
    <div class="settingSidebar">
        <a href="javascript:void(0)" class="settingPanelToggle"> <i class="fa fa-spin fa-cog"></i>
        </a>
        <div class="settingSidebar-body ps-container ps-theme-default">
            <div class=" fade show active">
                <div class="setting-panel-header">Setting Panel
                </div>
                <div class="p-15 border-bottom">
                    <h6 class="font-medium m-b-10">Select Layout</h6>
                    <div class="selectgroup layout-color w-50">
                        <label class="selectgroup-item">
                            <input type="radio" name="value" value="1"
                                class="selectgroup-input-radio select-layout" checked>
                            <span class="selectgroup-button">Light</span>
                        </label>
                        <label class="selectgroup-item">
                            <input type="radio" name="value" value="2"
                                class="selectgroup-input-radio select-layout">
                            <span class="selectgroup-button">Dark</span>
                        </label>
                    </div>
                </div>
                <div class="p-15 border-bottom">
                    <h6 class="font-medium m-b-10">Sidebar Color</h6>
                    <div class="selectgroup selectgroup-pills sidebar-color">
                        <label class="selectgroup-item">
                            <input type="radio" name="icon-input" value="1" class="selectgroup-input select-sidebar">
                            <span class="selectgroup-button selectgroup-button-icon" data-toggle="tooltip"
                                data-original-title="Light Sidebar"><i class="fas fa-sun"></i></span>
                        </label>
                        <label class="selectgroup-item">
                            <input type="radio" name="icon-input" value="2" class="selectgroup-input select-sidebar"
                                checked>
                            <span class="selectgroup-button selectgroup-button-icon" data-toggle="tooltip"
                                data-original-title="Dark Sidebar"><i class="fas fa-moon"></i></span>
                        </label>
                    </div>
                </div>
                <div class="p-15 border-bottom">
                    <h6 class="font-medium m-b-10">Color Theme</h6>
                    <div class="theme-setting-options">
                        <ul class="choose-theme list-unstyled mb-0">
                            <li title="white" class="active">
                                <div class="white"></div>
                            </li>
                            <li title="cyan">
                                <div class="cyan"></div>
                            </li>
                            <li title="black">
                                <div class="black"></div>
                            </li>
                            <li title="purple">
                                <div class="purple"></div>
                            </li>
                            <li title="orange">
                                <div class="orange"></div>
                            </li>
                            <li title="green">
                                <div class="green"></div>
                            </li>
                            <li title="red">
                                <div class="red"></div>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="p-15 border-bottom">
                    <div class="theme-setting-options">
                        <label class="m-b-0">
                            <input type="checkbox" name="custom-switch-checkbox" class="custom-switch-input"
                                id="mini_sidebar_setting">
                            <span class="custom-switch-indicator"></span>
                            <span class="control-label p-l-10">Mini Sidebar</span>
                        </label>
                    </div>
                </div>
                <div class="p-15 border-bottom">
                    <div class="theme-setting-options">
                        <label class="m-b-0">
                            <input type="checkbox" name="custom-switch-checkbox" class="custom-switch-input"
                                id="sticky_header_setting">
                            <span class="custom-switch-indicator"></span>
                            <span class="control-label p-l-10">Sticky Header</span>
                        </label>
                    </div>
                </div>
                <div class="mt-4 mb-4 p-3 align-center rt-sidebar-last-ele">
                    <a href="#" class="btn btn-icon icon-left btn-primary btn-restore-theme">
                        <i class="fas fa-undo"></i> Restore Default
                    </a>
                </div>
            </div>
        </div>
    </div>





@endsection

@section('script')
    @if (array_sum($monthlyMeasureCounts['tgt']) + array_sum($monthlyMeasureCounts['tgc']) + array_sum($monthlyMeasureCounts['mat']) > 0)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const chart = new ApexCharts(document.querySelector('#nationalMeasuresChart'), {
                    series: [
                        { name: 'TOGOTELECOM', data: @json($monthlyMeasureCounts['tgt']) },
                        { name: 'TOGOCEL', data: @json($monthlyMeasureCounts['tgc']) },
                        { name: 'MOOV', data: @json($monthlyMeasureCounts['mat']) }
                    ],
                    chart: {
                        type: 'bar',
                        height: 330,
                        toolbar: { show: false },
                        fontFamily: 'inherit'
                    },
                    colors: ['#133272', '#ffd100', '#405a91'],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '48%',
                            borderRadius: 4
                        }
                    },
                    dataLabels: { enabled: false },
                    stroke: { show: true, width: 2, colors: ['transparent'] },
                    xaxis: {
                        categories: @json($monthLabels),
                        labels: { style: { colors: '#758197' } }
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        decimalsInFloat: 0,
                        title: { text: 'Nombre de mesures' },
                        labels: {
                            formatter: function (value) {
                                return Math.round(value);
                            }
                        }
                    },
                    legend: { position: 'bottom', horizontalAlign: 'center' },
                    grid: { borderColor: '#edf1f7', strokeDashArray: 4 },
                    tooltip: {
                        y: {
                            formatter: function (value) {
                                return value + (value === 1 ? ' mesure' : ' mesures');
                            }
                        }
                    },
                    responsive: [{
                        breakpoint: 576,
                        options: {
                            chart: { height: 300 },
                            plotOptions: { bar: { columnWidth: '58%' } },
                            legend: { fontSize: '11px' }
                        }
                    }]
                });

                chart.render();
            });
        </script>
    @endif
@endsection
