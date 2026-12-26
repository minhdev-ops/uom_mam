@extends('layouts.app')

@section('title', 'Không tìm thấy trang — Ươm')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-ui.empty-state icon="🔍" title="Không tìm thấy trang này" description="Có thể ý tưởng đã bị gỡ hoặc đường link bị sai. Thử quay về trang khám phá nhé.">
            <x-ui.button :href="route('feed')" variant="primary">Về trang khám phá</x-ui.button>
        </x-ui.empty-state>
    </div>
@endsection
