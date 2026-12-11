<label for="mes" class="block text-sm font-medium">
    Mês
    <select id="mes" name="mes" required class="block w-full mt-2">
        @foreach(['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $indice => $nome)
            <option value="{{ $indice + 1 }}" @selected((int) $mes === $indice + 1)>
                {{ $nome }}
            </option>
        @endforeach
    </select>
</label>
<label for="ano" class="block text-sm font-medium">
    Ano
    <input id="ano" type="number" name="ano" min="2000" max="2100" required value="{{ $ano }}" class="block w-full mt-2">
</label>
