{{-- En-tête commun : titre, entreprise, période, filtres --}}
<h1>{{ $header->title }}</h1>
<p class="meta"><strong>{{ $header->companyName }}</strong> — {{ $header->periodLabel }}</p>
@foreach ($header->filterLabels as $filterLabel)
    <p class="meta">{{ $filterLabel }}</p>
@endforeach
<div class="footer">
    Généré le {{ $header->generatedAt->format('d/m/Y à H:i') }} par {{ $header->generatedBy }}
</div>
