<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <title>{{ $user->name }} — {{ __('Resume') }}</title>

        <style>
            @page {
                margin: 38px 42px;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                color: rgb(31, 41, 55);
                font-family: 'DejaVu Sans', sans-serif;
                font-size: 10.5px;
                line-height: 1.55;
            }

            a {
                color: rgb(13, 118, 110);
                text-decoration: none;
            }

            .header {
                border-bottom: 2px solid rgb(13, 148, 136);
                padding-bottom: 16px;
            }

            .name {
                margin: 0;
                color: rgb(15, 23, 42);
                font-size: 28px;
                font-weight: 700;
                letter-spacing: -0.4px;
            }

            .headline {
                margin: 5px 0 0;
                color: rgb(13, 118, 110);
                font-size: 12px;
                font-weight: 700;
            }

            .contact {
                margin-top: 9px;
                color: rgb(71, 85, 105);
                font-size: 9.5px;
            }

            .contact span {
                margin-right: 10px;
            }

            .section {
                margin-top: 20px;
            }

            .section-title {
                margin: 0 0 9px;
                border-bottom: 1px solid rgb(209, 213, 219);
                padding-bottom: 4px;
                color: rgb(13, 118, 110);
                font-size: 9px;
                font-weight: 700;
                letter-spacing: 1.4px;
                text-transform: uppercase;
            }

            .summary {
                margin: 0;
                color: rgb(51, 65, 85);
            }

            .item {
                margin-bottom: 12px;
            }

            .item:last-child {
                margin-bottom: 0;
            }

            .item-head {
                width: 100%;
            }

            .item-title {
                color: rgb(15, 23, 42);
                font-size: 11px;
                font-weight: 700;
            }

            .item-subtitle {
                color: rgb(71, 85, 105);
                font-size: 10px;
            }

            .item-date {
                color: rgb(100, 116, 139);
                font-size: 9px;
                text-align: right;
            }

            .description {
                margin: 4px 0 0;
                color: rgb(71, 85, 105);
            }

            .details {
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .details li {
                margin-bottom: 4px;
            }

            .label {
                color: rgb(100, 116, 139);
                font-size: 9px;
                font-weight: 700;
                text-transform: uppercase;
            }

            .skills {
                margin: 0;
                color: rgb(51, 65, 85);
            }

            .footer {
                margin-top: 24px;
                border-top: 1px solid rgb(229, 231, 235);
                padding-top: 8px;
                color: rgb(148, 163, 184);
                font-size: 8px;
                text-align: center;
            }
        </style>
    </head>
    <body>
        <header class="header">
            <h1 class="name">{{ $user->name }}</h1>

            @if ($profile->headline)
                <p class="headline">{{ $profile->headline }}</p>
            @endif

            @php
                $showContact = $showContact ?? true;
                $location = collect([$profile->city, $profile->country])->filter()->implode(', ');
                $contact = collect($showContact ? [$profile->phone, $user->email, $location] : [$location])->filter();
            @endphp

            <div class="contact">
                @foreach ($contact as $item)
                    <span>{{ $item }}</span>
                @endforeach

                @if ($profile->linkedin_url)
                    <span><a href="{{ $profile->linkedin_url }}">{{ $profile->linkedin_url }}</a></span>
                @endif

                @if ($profile->portfolio_url)
                    <span><a href="{{ $profile->portfolio_url }}">{{ $profile->portfolio_url }}</a></span>
                @endif
            </div>
        </header>

        @if ($profile->summary)
            <section class="section">
                <h2 class="section-title">{{ __('Profile') }}</h2>
                <p class="summary">{!! nl2br(e($profile->summary)) !!}</p>
            </section>
        @endif

        @if ($profile->experiences->isNotEmpty())
            <section class="section">
                <h2 class="section-title">{{ __('Experience') }}</h2>

                @foreach ($profile->experiences as $experience)
                    <div class="item">
                        <table class="item-head" cellpadding="0" cellspacing="0">
                            <tr>
                                <td>
                                    <div class="item-title">{{ $experience->title }}</div>
                                    <div class="item-subtitle">
                                        {{ $experience->company }}@if ($experience->location) · {{ $experience->location }}@endif
                                    </div>
                                </td>
                                <td class="item-date">
                                    {{ $experience->start_date->format('M Y') }} –
                                    {{ $experience->is_current ? __('Present') : $experience->end_date?->format('M Y') }}
                                </td>
                            </tr>
                        </table>

                        @if ($experience->description)
                            <p class="description">{!! nl2br(e($experience->description)) !!}</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($profile->educations->isNotEmpty())
            <section class="section">
                <h2 class="section-title">{{ __('Education') }}</h2>

                @foreach ($profile->educations as $education)
                    <div class="item">
                        <table class="item-head" cellpadding="0" cellspacing="0">
                            <tr>
                                <td>
                                    <div class="item-title">{{ $education->degree }}</div>
                                    <div class="item-subtitle">
                                        {{ $education->institution }}@if ($education->field_of_study) · {{ $education->field_of_study }}@endif
                                    </div>
                                </td>
                                <td class="item-date">
                                    {{ $education->start_date->format('M Y') }} –
                                    {{ $education->is_current ? __('Present') : $education->end_date?->format('M Y') }}
                                </td>
                            </tr>
                        </table>

                        @if ($education->description)
                            <p class="description">{!! nl2br(e($education->description)) !!}</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif

        @if ($profile->skills->isNotEmpty())
            <section class="section">
                <h2 class="section-title">{{ __('Skills') }}</h2>
                <p class="skills">{{ $profile->skills->pluck('name')->implode(' · ') }}</p>
            </section>
        @endif

        <section class="section">
            <h2 class="section-title">{{ __('Additional details') }}</h2>

            <ul class="details">
                @if ($profile->study_level)
                    <li><span class="label">{{ __('Study level') }}:</span> {{ $profile->study_level->label() }}</li>
                @endif

                @if ($profile->institution)
                    <li><span class="label">{{ __('Institution') }}:</span> {{ $profile->institution }}</li>
                @endif

                @if ($profile->field_of_study)
                    <li><span class="label">{{ __('Field of study') }}:</span> {{ $profile->field_of_study }}</li>
                @endif

                @if ($profile->arrival_date)
                    <li><span class="label">{{ __('Arrival') }}:</span> {{ $profile->arrival_date->format('F Y') }}</li>
                @endif

                @if ($profile->preferred_city)
                    <li><span class="label">{{ __('Preferred city') }}:</span> {{ $profile->preferred_city }}</li>
                @endif

                @if ($profile->expected_salary_min || $profile->expected_salary_max)
                    <li>
                        <span class="label">{{ __('Expected salary') }}:</span>
                        {{ $profile->expected_salary_currency }}
                        @if ($profile->expected_salary_min && $profile->expected_salary_max)
                            {{ number_format($profile->expected_salary_min) }} – {{ number_format($profile->expected_salary_max) }}
                        @else
                            {{ number_format($profile->expected_salary_min ?: $profile->expected_salary_max) }}
                        @endif
                        / {{ __('month') }}
                    </li>
                @endif
            </ul>
        </section>

        <p class="footer">{{ __('Generated by LivWork') }} · {{ now()->format('F Y') }}</p>
    </body>
</html>
