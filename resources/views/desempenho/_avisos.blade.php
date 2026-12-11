@if($errors->any())
    <div role="alert" class="bg-red-100 text-red-800 p-4 mb-6 rounded-lg">
        <p class="font-semibold">
            Revise os dados informados.
        </p>
        <ul class="list-disc pl-5 mt-2">
            @foreach($errors->all() as $erro)
                <li>
                    {{ $erro }}
                </li>
            @endforeach
        </ul>
    </div>
@endif
