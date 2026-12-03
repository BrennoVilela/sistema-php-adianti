<?php
/**
 * CONTROL (formulário) = uma "tela" é uma classe PHP que estende TPage.
 *
 * Ciclo de vida:
 *  1) __construct()  -> MONTA a tela (campos, botões). Roda toda vez que a página é aberta.
 *  2) onEdit($param) -> carrega um registro do banco para dentro do form (ou limpa, se for novo).
 *  3) onSave($param) -> chamado quando o usuário clica em "Salvar".
 *
 * Os métodos "onXxx" são AÇÕES: o botão/link aponta para eles via TAction.
 */
class ClienteForm extends TPage
{
    private $form;

    public function __construct()
    {
        parent::__construct();

        // BootstrapFormBuilder = o <form> já estilizado. O parâmetro é o NOME do form.
        $this->form = new BootstrapFormBuilder('form_Cliente');
        $this->form->setFormTitle('Cliente');

        // 1) Cria os CAMPOS (widgets). O parâmetro é o nome — igual ao atributo do Model!
        //    É essa igualdade de nomes que faz o form "conversar" com o Cliente automaticamente.
        $id     = new TEntry('id');
        $nome   = new TEntry('nome');
        $email  = new TEntry('email');
        $cidade = new TEntry('cidade');
        $ativo  = new TRadioGroup('ativo');

        $ativo->addItems(['Y' => 'Sim', 'N' => 'Não']);
        $ativo->setLayout('horizontal');
        $ativo->setValue('Y');           // valor padrão para cliente novo

        // 2) Propriedades dos campos
        $id->setEditable(FALSE);         // o id é gerado pelo banco
        $id->setSize('30%');
        $nome->setSize('100%');
        $email->setSize('100%');
        $cidade->setSize('100%');

        // 3) Validações (rodam no $this->form->validate() dentro do onSave)
        $nome->addValidation('Nome', new TRequiredValidator);
        $email->addValidation('E-mail', new TEmailValidator);

        // 4) Coloca os campos no layout: addFields([coluna1, coluna2...])
        $this->form->addFields([new TLabel('ID')],     [$id]);
        $this->form->addFields([new TLabel('Nome', 'red')], [$nome]);   // 'red' = asterisco de obrigatório visual
        $this->form->addFields([new TLabel('E-mail')], [$email]);
        $this->form->addFields([new TLabel('Cidade')], [$cidade]);
        $this->form->addFields([new TLabel('Ativo')],  [$ativo]);

        // 5) Botões. TAction([classe, 'método']) = "quando clicar, chame este método"
        $btn = $this->form->addAction('Salvar', new TAction([$this, 'onSave']), 'fa:save');
        $btn->class = 'btn btn-sm btn-primary';
        $this->form->addActionLink('Novo',   new TAction([$this, 'onEdit']), 'fa:eraser red');
        $this->form->addActionLink('Voltar', new TAction(['ClienteList', 'onReload']), 'fa:arrow-left blue');

        // 6) Container: breadcrumb (migalhas, lidas do menu.xml) + form
        $vbox = new TVBox;
        $vbox->style = 'width: 100%';
        $vbox->add(new TXMLBreadCrumb('menu.xml', 'ClienteList'));
        $vbox->add($this->form);
        parent::add($vbox);
    }

    /**
     * Abre o formulário. Se vier ?key=ID (clicou em "Editar" na lista), carrega o cliente.
     */
    public function onEdit($param)
    {
        try {
            if (isset($param['key'])) {
                TTransaction::open('curso');            // abre conexão com app/config/curso.php
                $cliente = new Cliente($param['key']);  // SELECT * FROM cliente WHERE id = ?
                $this->form->setData($cliente);         // joga os valores nos campos
                TTransaction::close();                  // fecha (COMMIT)
            } else {
                $this->form->clear(TRUE);               // cliente novo: limpa tudo
            }
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
            TTransaction::rollback();                   // desfaz se algo deu errado
        }
    }

    /**
     * Salvar: validar -> montar objeto -> gravar.
     */
    public function onSave($param)
    {
        try {
            TTransaction::open('curso');

            $this->form->validate();                    // lança exceção se algum validador falhar
            $dados = $this->form->getData();            // stdClass com o que está nos campos

            $cliente = new Cliente;
            $cliente->fromArray((array) $dados);        // copia campos -> atributos do Model
            $cliente->store();                          // INSERT (sem id) ou UPDATE (com id)

            $dados->id = $cliente->id;                  // devolve o id gerado para o campo
            $this->form->setData($dados);               // mantém o form preenchido

            TTransaction::close();                      // COMMIT
            new TMessage('info', 'Cliente salvo com sucesso!');
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());    // caixa de erro na tela
            $this->form->setData($this->form->getData()); // não perde o que o usuário digitou
            TTransaction::rollback();                   // ROLLBACK
        }
    }
}
