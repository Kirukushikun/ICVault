{{--
    A standalone Lab Vault project, shown as it was built. Its page keeps its
    own styles and scripts inside the frame, so none of them can reach the
    platform header above it. The 57px is that header's height. The wrapping
    div is where Livewire puts its own attributes.
--}}
<div>
    <iframe src="{{ route('lab.frame', $slug) }}" title="{{ $project['title'] }}"
            allow="clipboard-write; fullscreen"
            style="display:block;width:100%;height:calc(100dvh - 57px);border:0"></iframe>
</div>
