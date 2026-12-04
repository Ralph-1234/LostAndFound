@props(['item'])

{{--
    The descriptive tags on an item, with the pivot data for each.

    The note describes the item, so it is public. The tag marked primary is
    the main distinguishing feature of the item.
--}}
@if($item->tags->isNotEmpty())
    <div class="mt-3 flex flex-wrap gap-1.5">
        @foreach($item->tags as $tag)
            <span class="inline-flex items-center gap-1 text-xs bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full"
                  @if($tag->pivot->tag_note) title="{{ $tag->pivot->tag_note }}" @endif>
                {{ $tag->name }}
                @if($tag->pivot->tag_note)
                    <span class="text-gray-500">&middot; {{ $tag->pivot->tag_note }}</span>
                @endif
                @if($tag->pivot->is_primary)
                    <span class="text-gray-400">(main feature)</span>
                @endif
            </span>
        @endforeach
    </div>
@endif
