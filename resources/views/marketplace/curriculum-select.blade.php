<label>Curriculum
    <select name="curriculum_id" @required($required)>
        <option value="">{{ $required ? 'Choose a curriculum' : 'All curricula' }}</option>
        @foreach($curricula as $item)
            <option value="{{ $item->id }}" @selected((int) $selected === (int) $item->id)>
                {{ $item->board }} · Class {{ $item->grade }} · {{ $item->subject }} {{ $item->variant }} · {{ $item->academic_session }} · v{{ $item->version }}
            </option>
        @endforeach
    </select>
</label>
