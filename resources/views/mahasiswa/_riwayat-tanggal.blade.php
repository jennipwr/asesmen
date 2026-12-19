<select name="tanggal" class="form-select" aria-label="Rentang tanggal" onchange="this.form.submit()">
    @foreach (['semua'=>'Semua tanggal','hari_ini'=>'Hari ini','7'=>'7 hari terakhir','30'=>'30 hari terakhir'] as $key => $label)
        <option value="{{ $key }}" @selected((string) $tanggal === (string) $key)>{{ $label }}</option>
    @endforeach
</select>
