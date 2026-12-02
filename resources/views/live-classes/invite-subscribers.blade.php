<details class="live-class-roster" @if(old('demo_video_id')) open @endif>
    <summary>Invite demo video subscribers</summary>
    @if($demos->isEmpty())
        <p class="field-help">Your approved demo videos with subscribers will appear here.</p>
    @else
        <label for="invite-demo-video">Demo video</label>
        <select id="invite-demo-video" name="demo_video_id">
            <option value="">Select a demo video</option>
            @foreach($demos as $demo)
                <option value="{{ $demo->id }}" data-url="{{ route('teacher.live-classes.subscribers', $demo) }}" @selected((string) old('demo_video_id') === (string) $demo->id)>{{ $demo->title }}</option>
            @endforeach
        </select>
        <p id="subscriber-status" class="field-help" role="status"></p>
        <div id="subscriber-choices" class="subscriber-choices"></div>
        <noscript><p class="field-help">Use student portal email addresses to invite students.</p></noscript>
        @php
            $previousIds = array_values(array_map('strval', array_filter((array) old('subscriber_ids', []), 'is_scalar')));
        @endphp
        <script>
            (() => {
                const select = document.getElementById('invite-demo-video');
                const choices = document.getElementById('subscriber-choices');
                const status = document.getElementById('subscriber-status');
                const previousIds = new Set(@json($previousIds));
                let requestId = 0;

                async function loadSubscribers(restore = false) {
                    const currentRequest = ++requestId;
                    choices.replaceChildren();
                    const url = select.selectedOptions[0]?.dataset.url;
                    status.textContent = url ? 'Loading subscribers…' : '';
                    if (!url) return;

                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error('Could not load subscribers');
                        const students = await response.json();
                        if (currentRequest !== requestId) return;

                        for (const student of students) {
                            const label = document.createElement('label');
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.name = 'subscriber_ids[]';
                            checkbox.value = student.id;
                            checkbox.checked = restore && previousIds.has(String(student.id));
                            label.append(checkbox, document.createTextNode(student.name));
                            choices.append(label);
                        }
                        status.textContent = students.length ? 'Select the students you want to invite.' : 'No students have subscribed to this video.';
                    } catch {
                        if (currentRequest === requestId) {
                            status.textContent = 'Subscribers could not be loaded. Select the video again or enter student emails.';
                        }
                    }
                }

                select.addEventListener('change', () => loadSubscribers());
                loadSubscribers(true);
            })();
        </script>
    @endif
</details>
