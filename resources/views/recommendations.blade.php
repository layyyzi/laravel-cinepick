<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Обери настрій, жанр і час — CinePick знайде ідею для твого кіновечора.">
    <title>CinePick — кіно під твій настрій</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=2">
</head>
<body>
<div class="page">
    <header class="header">
        <a class="brand" href="{{ route('recommendations') }}" aria-label="CinePick — головна">
            <span class="brand-icon">@include('partials.icon', ['name' => 'play'])</span> Cine<span>Pick</span>
        </a>
        <span class="header-caption">Твій маленький кіноклуб</span>
        <a class="nav-link" href="#history">Історія підборів @include('partials.icon', ['name' => 'external'])</a>
    </header>

    <main>
        <section class="hero" aria-labelledby="page-title">
            <div>
                <p class="eyebrow"><span></span> Вечір для хорошого кіно</p>
                <h1 id="page-title">Менше пошуків.<br><em>Більше кіно.</em></h1>
                <p class="hero-text">Замість нескінченного «що подивитися?» — кілька простих<br class="desktop-break"> запитань і фільм під твій сьогоднішній настрій.</p>
            </div>
            <div class="hero-ticket" aria-hidden="true">
                <span>ADMIT ONE</span><div class="ticket-icon">@include('partials.icon', ['name' => 'film'])</div><strong>ТВІЙ ВЕЧІР</strong><small>Гарне кіно починається з настрою</small><div class="ticket-dash"></div><span>CINEPICK · NO. 008</span>
            </div>
        </section>

        <div class="workspace">
            <section class="form-card" aria-labelledby="form-title">
                <div class="section-heading"><div><p class="eyebrow">01 / Налаштуй вечір</p><h2 id="form-title">Що сьогодні до душі?</h2></div></div>
                @if ($errors->any())
                    <div class="error-summary" role="alert">Перевір поля нижче — дещо потрібно виправити.</div>
                @endif

                <form method="POST" action="{{ route('recommendations') }}">
                    @csrf
                    <fieldset class="mood-fieldset" @if($errors->has('mood')) aria-describedby="mood-error" @endif>
                        <legend>Який у тебе настрій?</legend>
                        <div class="mood-grid">
                            @foreach ($moods as $value => $label)
                                <label class="mood-option">
                                    <input type="radio" name="mood" value="{{ $value }}" @checked(old('mood', $result['mood'] ?? 'relax') === $value) required>
                                    <span class="mood-symbol">@include('partials.icon', ['name' => ['relax' => 'coffee', 'adventure' => 'mountain', 'think' => 'message', 'inspire' => 'bulb'][$value]])</span>
                                    <span>{{ $label }}</span><span class="radio-mark" aria-hidden="true"></span>
                                </label>
                            @endforeach
                        </div>
                        @error('mood')<p class="field-error" id="mood-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="form-row">
                        <div class="field">
                            <label for="genre">Улюблений жанр</label>
                            <select id="genre" name="genre" required @if($errors->has('genre')) aria-invalid="true" aria-describedby="genre-error" @endif>
                                @foreach ($genres as $value => $label)
                                    <option value="{{ $value }}" @selected(old('genre', $result['genre'] ?? 'any') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('genre')<p class="field-error" id="genre-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="max_minutes">Маєш часу, хв</label>
                            @php($timeValue = old('max_minutes', $result['max_minutes'] ?? 120))
                            <input id="max_minutes" type="number" name="max_minutes" min="60" max="240" step="15" value="{{ is_scalar($timeValue) ? $timeValue : '' }}" required aria-describedby="time-hint{{ $errors->has('max_minutes') ? ' time-error' : '' }}" @if($errors->has('max_minutes')) aria-invalid="true" @endif>
                            <small id="time-hint">Від 60 до 240, крок 15 хв</small>
                            @error('max_minutes')<p class="field-error" id="time-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <button class="submit-button" type="submit"><span class="button-icon">@include('partials.icon', ['name' => 'search'])</span> Знайти мій фільм <span class="button-arrow">@include('partials.icon', ['name' => 'arrow-right'])</span></button>
                    <p class="form-note">Маленький вибір для великого кіновечора.</p>
                </form>
            </section>

            <section class="result-card" id="result" aria-labelledby="result-title" aria-live="polite">
                <div class="result-heading"><p class="eyebrow">02 / Твій вибір на вечір</p><span class="status-dot"></span></div>
                @if ($result && $result['movie'])
                    @php($movie = $result['movie'])
                    <div class="movie-art art-{{ $movie['color'] }}" aria-hidden="true"><span class="art-circle"></span><span class="art-orbit"></span><span class="art-label">A GOOD NIGHT STARTS HERE</span><strong>{{ $movie['original_title'] }}</strong><span class="art-year">{{ $movie['year'] }}</span></div>
                    <div class="result-body">
                        <p class="match-label">Знайшли дещо для тебе</p>
                        <h2 id="result-title">{{ $movie['title'] }}</h2>
                        <p class="movie-meta">{{ $movie['original_title'] }} <span>·</span> {{ $movie['year'] }} <span>·</span> {{ $movie['minutes'] }} хв</p>
                        <div class="tags">@foreach ($movie['genres'] as $genre)<span>{{ $genres[$genre] }}</span>@endforeach</div>
                        <p class="movie-description">{{ $movie['description'] }}</p>
                        <p class="match-reason">Відповідає настрою «{{ $moods[$result['mood']] }}» та вкладається у твої {{ $result['max_minutes'] }} хв.</p>
                        <a class="source-link" href="{{ $movie['source'] }}" target="_blank" rel="noopener noreferrer">Про фільм на сайті студії @include('partials.icon', ['name' => 'external'])</a>
                    </div>
                @elseif ($result)
                    <div class="empty-result no-match"><div class="empty-icon">@include('partials.icon', ['name' => 'search'])</div><p class="eyebrow">Трохи більше простору для вибору</p><h2 id="result-title">Цього разу без збігів</h2><p>У нашому невеликому каталозі немає фільму з такими умовами. Спробуй інший жанр або додай часу.</p><span class="empty-caption">Спробу збережено в історії</span></div>
                @else
                    <div class="empty-result"><div class="reel" aria-hidden="true"><span></span><span></span><span></span><span></span><i></i></div><p class="eyebrow">Тут починається твій кіновечір</p><h2 id="result-title">Кіно знайдеться.<br>Обери настрій.</h2><p>Заповни форму поруч — і тут з’явиться твій фільм з коротким описом.</p><span class="empty-caption">{{ $catalogCount }} історій · без спойлерів</span></div>
                @endif
            </section>
        </div>

        <section class="history" id="history" aria-labelledby="history-title">
            <div class="history-heading"><div><p class="eyebrow">03 / Твій кіножурнал</p><h2 id="history-title">Останні підбори<span class="history-count">{{ $history->count() }}/10</span></h2></div><p>Найсвіжіші — зверху</p></div>
            @if ($history->isEmpty())
                <div class="history-empty"><span>@include('partials.icon', ['name' => 'film'])</span><div><strong>Перший вечір ще попереду</strong><p>Тут з’являться твої останні 10 підборів. Почни з форми вище.</p></div></div>
            @else
                <div class="history-list">
                    @foreach ($history as $entry)
                        <details class="history-item" data-history-id="{{ $entry->id }}">
                            <summary>
                                <span class="history-number">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="history-film"><strong>{{ $entry->movie['title'] ?? 'Без збігів' }}</strong><small>{{ $entry->movie ? $entry->movie['original_title'].' · '.$entry->movie['minutes'].' хв' : 'Спробуй змінити умови' }}</small></span>
                                <span class="history-mood">{{ $moods[$entry->mood] }}</span>
                                <span class="history-date">{{ \Carbon\Carbon::parse($entry->created_at)->format('d.m · H:i') }}</span>
                                <span class="expand-icon" aria-hidden="true">+</span>
                            </summary>
                            <div class="history-details"><div class="tags"><span>{{ $genres[$entry->genre] }}</span><span>До {{ $entry->max_minutes }} хв</span><span>Підбір №{{ $entry->id }}</span></div><p>{{ $entry->movie['description'] ?? 'Фільму з одночасним збігом настрою, жанру та доступного часу в каталозі немає.' }}</p></div>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
    <footer><a class="brand footer-brand" href="{{ route('recommendations') }}">Cine<span>Pick</span></a><p>Для вечорів, які хочеться запам’ятати.</p><a href="https://github.com/layyyzi/laravel-cinepick" target="_blank" rel="noopener noreferrer">Про проєкт @include('partials.icon', ['name' => 'external'])</a></footer>
</div>
</body>
</html>
