@if (filled($url))
    <video
        src="{{ $url }}"
        controls
        preload="metadata"
        wire:key="{{ $url }}"
        x-data
        x-on:loadedmetadata="$set('video_duration', Math.max(1, Math.round($event.target.duration)))"
        style="width: 100%; max-height: 24rem; border-radius: 0.5rem; background: #000"
    ></video>
@endif
