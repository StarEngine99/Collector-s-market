@php
    $rarityLabels = ['special' => 'ĐẶC BIỆT', 'rare' => 'HIẾM', 'common' => 'THƯỜNG'];
@endphp
<article class="wish-reward-card wish-rarity-{{ $rarity }}">
    <div class="wish-reward-card__frame">
        <div class="wish-reward-card__image">
            @if ($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $title }}" loading="lazy">
            @else
                <i class="bi {{ $rarity === 'rare' ? 'bi-ticket-perforated' : 'bi-stars' }}" aria-hidden="true"></i>
            @endif
        </div>
        <div class="wish-reward-card__content">
            <span class="wish-reward-card__rarity">{{ $rarityLabels[$rarity] ?? 'THƯỜNG' }}</span>
            <h3 class="wish-reward-card__title">{{ $title }}</h3>
            @if ($caption)
                <p class="wish-reward-card__caption">{{ $caption }}</p>
            @endif
            @if ($pityStep !== null)
                <small class="wish-reward-card__pity">Lượt bảo hiểm: {{ $pityStep }}</small>
            @endif
            @if ($claimStatus)
                <span class="badge text-bg-secondary">{{ $claimStatus }}</span>
            @endif
        </div>
    </div>
</article>
