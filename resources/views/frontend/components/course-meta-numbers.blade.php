@props([
    'lessons' => 0,
    'students' => 0,
    'listClass' => 'list-wrap',
])

@if($lessons > 0 || $students > 0)
    <ul class="{{ $listClass }} course-metric-list">
        @if($lessons > 0)
            <li title="{{ __('Lessons') }}">
                <i class="flaticon-book"></i>
                <span class="count">{{ $lessons }}</span>
            </li>
        @endif
        @if($students > 0)
            <li title="{{ __('Students') }}">
                <i class="flaticon-mortarboard"></i>
                <span class="count">{{ $students }}</span>
            </li>
        @endif
    </ul>
@endif
