# Guia rápido: PHP + Adianti Framework

Projeto de estudo: um CRUD de **Clientes**. Tudo aqui foi testado rodando (listar, validar, criar, editar, excluir).

## Como rodar

```bash
cd meu-primeiro-adianti
php -S localhost:8000 -t .
```

Abra http://localhost:8000 e entre com `admin` / `admin` (usuário de demonstração do template), unidade "Unit A".
Telas novas: http://localhost:8000/index.php?class=ClienteList

---

## 1. A ideia central

PHP roda **no servidor**. O navegador só recebe HTML/CSS/JS pronto. O Adianti gera esse front
a partir de classes PHP.

```
Navegador ──pede index.php?class=ClienteList──▶ PHP/Adianti ──consulta──▶ SQLite
Navegador ◀────────────── HTML montado ───────── PHP/Adianti ◀──dados────
```

## 2. Toda URL segue o mesmo padrão

```
index.php?class=ClienteForm&method=onEdit&key=4
          └─ qual classe ┘ └─ qual método ┘ └─ parâmetros (viram $param)
```

- `class`  → a classe (tela) que será instanciada
- `method` → o método dela que será executado (se omitido, só monta a tela)
- o resto → chega no método como o array `$param`

Os botões do Adianti (`TAction`) são só "atalhos" que montam essa URL para você.

## 3. Mapa de pastas (o que importa)

| Pasta / arquivo            | O que é                                                        |
|----------------------------|----------------------------------------------------------------|
| `index.php`                | Porta de entrada. Lê `class`/`method` e chama a classe certa   |
| `init.php`                 | Carrega o framework e o autoload                               |
| `lib/adianti/`             | O **framework** em si (não se mexe aqui)                       |
| `app/model/`               | **Models**: uma classe por tabela (`TRecord`)                  |
| `app/control/`             | **Controls**: as telas e suas ações (`TPage`)                  |
| `app/service/`             | Serviços / APIs / regras reutilizáveis                         |
| `app/config/*.php`         | Conexões com banco. O nome do arquivo = nome da conexão        |
| `app/config/application.php` | Configurações gerais (tema, idioma, debug)                   |
| `menu.xml`                 | Menu lateral                                                   |
| `app/database/*.db`        | Bancos SQLite deste template                                   |

**Autoload:** o nome do arquivo precisa ser igual ao nome da classe (`Cliente.php` → `class Cliente`).
Pode estar em qualquer subpasta de `app/model` ou `app/control`.

## 4. As 5 peças que você vai usar todo dia

| Classe          | Papel                                                | Neste projeto |
|-----------------|------------------------------------------------------|---------------|
| `TRecord`       | **Model** = 1 linha de tabela. `store()`, `delete()` | `Cliente.php` |
| `TTransaction`  | Abre/fecha conexão e transação (`open`/`close`/`rollback`) | em todo método que toca no banco |
| `TRepository` + `TCriteria` + `TFilter` | Consultas de **várias** linhas (WHERE, ORDER, LIMIT) | `ClienteList::onReload` |
| `TPage`         | Uma **tela**                                         | `ClienteForm`, `ClienteList` |
| `BootstrapFormBuilder` / `TDataGrid` | Formulário e tabela prontos | idem |

### O padrão de todo método que usa banco

```php
try {
    TTransaction::open('curso');    // 1. abre
    // ... trabalha com os Models ...
    TTransaction::close();          // 2. confirma (COMMIT)
} catch (Exception $e) {
    new TMessage('error', $e->getMessage());
    TTransaction::rollback();       // 3. desfaz se algo falhou
}
```

### Active Record em 4 linhas

```php
$c = new Cliente(4);          // SELECT ... WHERE id = 4
$c->cidade = 'Salvador';
$c->store();                  // UPDATE   (sem id => INSERT)
$c->delete();                 // DELETE
```

## 5. Os arquivos deste projeto, na ordem em que vale ler

1. `app/model/curso/Cliente.php`          → o Model (curtinho)
2. `app/control/curso/ClienteForm.php`    → montar form, `onEdit`, `onSave`
3. `app/control/curso/ClienteList.php`    → busca, datagrid, paginação, `onDelete`
4. `app/config/curso.php`                 → a conexão
5. `menu.xml`                             → o item "Clientes" no menu

Todos têm comentários explicando linha a linha.

## 6. Pegadinhas que você vai encontrar

- **Permissão:** toda tela precisa estar cadastrada como "programa" e liberada para um
  grupo (tabelas `system_program` e `system_group_program` em `permission.db`). Sem isso,
  o usuário comum recebe "permissão negada". Normalmente se faz pela tela
  *Administração → Programas / Grupos*.
- **Nome do campo = nome do atributo:** `new TEntry('nome')` só preenche/salva sozinho
  porque o Model tem `addAttribute('nome')`.
- **Sempre dentro de `TTransaction`:** usar um Model fora de `open()/close()` dá erro.
- **`TStandardForm` / `TStandardList`:** o template tem versões "prontas" que fazem tudo
  com poucas linhas de configuração (veja `SystemRoleForm` / `SystemRoleList`). Aqui
  escrevemos na mão de propósito, para você entender o que elas escondem. Na prática
  do dia a dia, vocês provavelmente usam essas.
- **Passos para uma tela nova:** (1) tabela → (2) Model → (3) arquivo de conexão se for
  banco novo → (4) Control → (5) cadastrar como programa/liberar grupo → (6) `menu.xml`.

## 7. Para continuar estudando

- Leia `SystemRoleForm.php` e `SystemRoleList.php` (versão "Standard" do mesmo CRUD)
- Troque `ClienteForm` para `extends TStandardForm` e veja quanto código some
- Adicione um campo (ex.: `telefone`): coluna no banco → `addAttribute` → campo no form → coluna no grid
- Documentação oficial: https://adiantiframework.com.br/docs
