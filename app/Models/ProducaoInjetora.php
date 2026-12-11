<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProducaoInjetora extends Model
{
    protected $table = 'producoes_injetora';

    protected $fillable = ['produto_id', 'usuario_id', 'codigo_modelo', 'descricao_modelo', 'data_producao', 'quantidade'];

    protected $casts = ['data_producao' => 'date', 'quantidade' => 'integer'];

    public function produto()
    {
        return $this->belongsTo(Produto::class)->withTrashed();
    }

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }
}
