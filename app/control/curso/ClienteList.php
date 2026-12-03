<?php
/**
 * CONTROL (listagem) = formulário de busca + DataGrid (tabela) + paginação.
 *
 * Fluxo:  abre a página -> show() chama onReload() -> onReload() busca no banco e
 *         preenche o datagrid -> HTML é enviado ao navegador.
 */
class ClienteList extends TPage
{
    private $form;
    private $datagrid;
    private $pageNavigation;
    private $loaded;

    public function __construct()
    {
        parent::__construct();

        // ---------- Formulário de busca ----------
        $this->form = new BootstrapFormBuilder('form_busca_Cliente');
        $this->form->setFormTitle('Clientes');

        $busca = new TEntry('busca');
        $busca->setSize('100%');
        $busca->setValue(TSession::getValue('ClienteList_busca'));   // lembra a busca (sessão)
        $this->form->addFields([new TLabel('Nome')], [$busca]);

        $this->form->addAction('Buscar', new TAction([$this, 'onSearch']), 'fa:search')->class = 'btn btn-sm btn-primary';
        $this->form->addActionLink('Novo', new TAction(['ClienteForm', 'onEdit']), 'fa:plus green');

        // ---------- DataGrid (a tabela) ----------
        $this->datagrid = new BootstrapDatagridWrapper(new TDataGrid);
        $this->datagrid->style = 'width: 100%';

        // TDataGridColumn(atributo do Model, título, alinhamento, largura)
        $col_id     = new TDataGridColumn('id',     'ID',     'center', '10%');
        $col_nome   = new TDataGridColumn('nome',   'Nome',   'left');
        $col_email  = new TDataGridColumn('email',  'E-mail', 'left');
        $col_cidade = new TDataGridColumn('cidade', 'Cidade', 'left');
        $col_ativo  = new TDataGridColumn('ativo',  'Ativo',  'center');

        // Transformer = função que muda COMO o valor aparece (sem mexer no banco)
        $col_ativo->setTransformer(function ($valor) {
            return $valor == 'Y' ? "<span class='badge bg-success'>Sim</span>"
                                 : "<span class='badge bg-danger'>Não</span>";
        });

        $this->datagrid->addColumn($col_id);
        $this->datagrid->addColumn($col_nome);
        $this->datagrid->addColumn($col_email);
        $this->datagrid->addColumn($col_cidade);
        $this->datagrid->addColumn($col_ativo);

        // Ações por linha. setField('id') = "mande o id desta linha como $param['key']"
        $editar = new TDataGridAction(['ClienteForm', 'onEdit']);
        $editar->setLabel('Editar');
        $editar->setImage('far:edit blue');
        $editar->setField('id');
        $this->datagrid->addAction($editar);

        $excluir = new TDataGridAction([$this, 'onDelete']);
        $excluir->setLabel('Excluir');
        $excluir->setImage('far:trash-alt red');
        $excluir->setField('id');
        $this->datagrid->addAction($excluir);

        $this->datagrid->createModel();   // "fecha" a montagem do grid

        // ---------- Paginação ----------
        $this->pageNavigation = new TPageNavigation;
        $this->pageNavigation->setAction(new TAction([$this, 'onReload']));
        $this->pageNavigation->setWidth($this->datagrid->getWidth());

        // ---------- Layout final ----------
        $vbox = new TVBox;
        $vbox->style = 'width: 100%';
        $vbox->add(new TXMLBreadCrumb('menu.xml', __CLASS__));
        $vbox->add($this->form);
        $vbox->add(TPanelGroup::pack('', $this->datagrid, $this->pageNavigation));
        parent::add($vbox);
    }

    /** Guarda o termo digitado na SESSÃO e recarrega a lista. */
    public function onSearch($param)
    {
        $dados = $this->form->getData();
        TSession::setValue('ClienteList_busca', $dados->busca);
        $this->onReload(['offset' => 0, 'first_page' => 1]);   // volta para a página 1
    }

    /** Busca no banco e preenche o datagrid. */
    public function onReload($param = NULL)
    {
        try {
            TTransaction::open('curso');

            $repository = new TRepository('Cliente');   // "repositório" = consultas de VÁRIOS objetos
            $limite     = 5;

            $criteria = new TCriteria;                  // CRITERIA = o WHERE / ORDER / LIMIT
            $criteria->setProperty('order',  'nome');
            $criteria->setProperty('limit',  $limite);
            $criteria->setProperty('offset', $param['offset'] ?? 0);

            if ($busca = TSession::getValue('ClienteList_busca')) {
                $criteria->add(new TFilter('nome', 'like', "%{$busca}%"));   // WHERE nome LIKE '%..%'
            }

            $clientes = $repository->load($criteria, FALSE);   // SELECT ... (retorna array de Cliente)

            $this->datagrid->clear();
            if ($clientes) {
                foreach ($clientes as $cliente) {
                    $this->datagrid->addItem($cliente);        // 1 objeto = 1 linha
                }
            }

            // Conta o total (sem limit/offset) para a paginação
            $criteria->resetProperties();
            $total = $repository->count($criteria);
            $this->pageNavigation->setCount($total);
            $this->pageNavigation->setProperties($param);
            $this->pageNavigation->setLimit($limite);

            TTransaction::close();
            $this->loaded = TRUE;
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
            TTransaction::rollback();
        }
    }

    /** Excluir em 2 passos: pergunta -> confirma. */
    public function onDelete($param)
    {
        $acao = new TAction([$this, 'onDeleteConfirm']);
        $acao->setParameters($param);                   // repassa o 'key' (id)
        new TQuestion('Deseja realmente excluir este cliente?', $acao);
    }

    public function onDeleteConfirm($param)
    {
        try {
            TTransaction::open('curso');
            $cliente = new Cliente($param['key']);
            $cliente->delete();                         // DELETE FROM cliente WHERE id = ?
            TTransaction::close();

            $this->onReload($param);
            new TMessage('info', 'Cliente excluído.');
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
            TTransaction::rollback();
        }
    }

    /** Garante que a lista carregue na 1ª abertura (quando nenhum método foi chamado). */
    public function show()
    {
        if (!$this->loaded AND (!isset($_GET['method']) OR !in_array($_GET['method'], ['onReload', 'onSearch']))) {
            $this->onReload(func_get_arg(0) ?? []);
        }
        parent::show();
    }
}
