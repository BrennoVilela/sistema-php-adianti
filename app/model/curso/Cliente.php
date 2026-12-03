<?php
/**
 * MODEL = a "tabela" representada como uma classe PHP (padrão Active Record).
 * Cada objeto Cliente é uma linha da tabela `cliente`.
 *
 * Você NÃO escreve SQL aqui: o TRecord já traz store(), delete(), load() etc.
 */
class Cliente extends TRecord
{
    const TABLENAME  = 'cliente';  // nome da tabela no banco
    const PRIMARYKEY = 'id';       // chave primária
    const IDPOLICY   = 'max';      // 'max' = próximo id = MAX(id)+1 | 'serial' = autoincremento do banco

    public function __construct($id = NULL, $callObjectLoad = TRUE)
    {
        parent::__construct($id, $callObjectLoad);   // se vier $id, já carrega a linha do banco
        parent::addAttribute('nome');                // cada coluna (menos o id) é declarada aqui
        parent::addAttribute('email');
        parent::addAttribute('cidade');
        parent::addAttribute('ativo');
    }
}
