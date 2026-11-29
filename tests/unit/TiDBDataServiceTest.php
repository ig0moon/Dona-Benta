<?php

use App\Services\TiDBAuthService;
use App\Services\TiDBDataService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Database\BaseConnection;

/**
 * @internal
 */
final class TiDBDataServiceTest extends CIUnitTestCase
{
    private BaseConnection $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->database = db_connect();
        session()->remove('tidb_user_id');

        $prefix = $this->database->getPrefix();
        $this->database->query('DROP TABLE IF EXISTS ' . $prefix . 'itens_pedido');
        $this->database->query('DROP TABLE IF EXISTS ' . $prefix . 'pedidos');
        $this->database->query('DROP TABLE IF EXISTS ' . $prefix . 'produtos');
        $this->database->query('DROP TABLE IF EXISTS ' . $prefix . 'perfis');
        $this->database->query('CREATE TABLE ' . $prefix . 'perfis (id VARCHAR(64) PRIMARY KEY, nome VARCHAR(255), email VARCHAR(255) UNIQUE, senha_hash VARCHAR(255), telefone VARCHAR(50), cep VARCHAR(20), bairro VARCHAR(100), logradouro VARCHAR(255), numero VARCHAR(50), complemento VARCHAR(100), role VARCHAR(50), avatar_url TEXT, criado_em DATETIME, created_at DATETIME, updated_at DATETIME)');
        $this->database->query('CREATE TABLE ' . $prefix . 'produtos (id VARCHAR(64) PRIMARY KEY, nome VARCHAR(255), categoria VARCHAR(50), preco DECIMAL(10,2), estoque INT, imagem_url TEXT, imagens_extras TEXT, foto_url TEXT, descricao_curta VARCHAR(500), descricao TEXT, destaque INT, disponivel INT, ativo INT, criado_em DATETIME, created_at DATETIME, updated_at DATETIME)');
        $this->database->query('CREATE TABLE ' . $prefix . 'pedidos (id VARCHAR(64) PRIMARY KEY, numero_pedido VARCHAR(50), cliente_id VARCHAR(64), usuario_id VARCHAR(64), itens TEXT, valor_total DECIMAL(10,2), tipo_entrega VARCHAR(50), endereco_entrega TEXT, data_agendada DATE, horario_agendado VARCHAR(50), data_entrega DATE, horario_entrega VARCHAR(50), forma_pagamento VARCHAR(50), observacoes TEXT, status VARCHAR(50), pago INT, criado_em DATETIME, created_at DATETIME, updated_at DATETIME)');
        $this->database->query('CREATE TABLE ' . $prefix . 'itens_pedido (id INTEGER PRIMARY KEY AUTOINCREMENT, pedido_id VARCHAR(64), produto_id VARCHAR(64), nome VARCHAR(255), nome_produto VARCHAR(255), quantidade INT, preco DECIMAL(10,2), criado_em DATETIME, created_at DATETIME)');
    }

    protected function tearDown(): void
    {
        session()->remove('tidb_user_id');
        foreach (['itens_pedido', 'pedidos', 'produtos', 'perfis'] as $table) {
            $this->database->query('DROP TABLE IF EXISTS ' . $this->database->getPrefix() . $table);
        }
        parent::tearDown();
    }

    public function testPublicCatalogIsReadOnlyAndUsesOnlyActiveTiDBProducts(): void
    {
        $this->database->table('produtos')->insertBatch([
            ['id' => 'visible', 'nome' => 'Bolo TiDB', 'categoria' => 'bolos', 'preco' => 10, 'ativo' => 1, 'disponivel' => 1],
            ['id' => 'hidden', 'nome' => 'Produto oculto', 'categoria' => 'bolos', 'preco' => 20, 'ativo' => 0, 'disponivel' => 1],
        ]);

        $service = new TiDBDataService();
        $result = $service->databaseRequest('GET', 'produtos', ['select' => '*']);
        $insert = $service->databaseRequest('POST', 'produtos', [], ['id' => 'malicioso', 'nome' => 'Sem permissão']);

        $this->assertSame(200, $result['status']);
        $this->assertSame(['visible'], array_column($result['data'], 'id'));
        $this->assertSame(401, $insert['status']);
        $this->assertSame(2, $this->database->table('produtos')->countAllResults());
    }

    public function testTiDBSignupStoresPasswordHashAndPreventsPrivilegeEscalation(): void
    {
        $auth = new TiDBAuthService();
        $result = $auth->auth('signup', [
            'email' => 'cliente@example.com',
            'password' => 'senha-segura-123',
            'data' => ['nome' => 'Cliente', 'telefone' => '41999990000'],
        ]);

        $this->assertSame(201, $result['status']);
        $userId = $result['data']['user']['id'];
        $profile = $this->database->table('perfis')->where('id', $userId)->get()->getRowArray();
        $this->assertNotSame('senha-segura-123', $profile['senha_hash']);
        $this->assertTrue(password_verify('senha-segura-123', $profile['senha_hash']));

        $service = new TiDBDataService($auth);
        $escalation = $service->databaseRequest('PATCH', 'perfis', ['id' => 'eq.' . $userId], ['role' => 'admin']);
        $this->assertSame(400, $escalation['status']);
        $updatedProfile = $this->database->table('perfis')->where('id', $userId)->get()->getRowArray();
        $this->assertSame('cliente', $updatedProfile['role']);
    }

    public function testAdminCanCreateProductWithoutProvidingAnId(): void
    {
        $adminId = bin2hex(random_bytes(16));
        $this->database->table('perfis')->insert([
            'id' => $adminId,
            'nome' => 'Igor',
            'email' => 'igor@admin.com',
            'role' => 'admin',
        ]);
        session()->set('tidb_user_id', $adminId);

        $result = (new TiDBDataService())->databaseRequest('POST', 'produtos', [], [
            'nome' => 'Produto de teste',
            'categoria' => 'bolos',
            'preco' => 25.50,
            'estoque' => 10,
            'imagem_url' => 'https://example.com/bolo.jpg',
            'descricao_curta' => 'Descrição curta',
            'descricao' => 'Descrição completa',
            'disponivel' => true,
            'destaque' => false,
        ]);

        $this->assertSame(201, $result['status']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $result['data'][0]['id']);
        $this->assertSame('Produto de teste', $this->database->table('produtos')
            ->where('id', $result['data'][0]['id'])
            ->get()
            ->getRowArray()['nome']);

        $productId = $result['data'][0]['id'];
        $service = new TiDBDataService();
        $read = $service->databaseRequest('GET', 'produtos', [
            'select' => '*',
            'id' => 'eq.' . $productId,
        ]);
        $this->assertSame(200, $read['status']);
        $this->assertSame('Produto de teste', $read['data'][0]['nome']);
        $this->assertSame('Descrição curta', $read['data'][0]['descricao_curta']);
        $this->assertSame(25.50, (float) $read['data'][0]['preco']);

        $update = $service->databaseRequest('PATCH', 'produtos', [
            'id' => 'eq.' . $productId,
        ], [
            'descricao_curta' => 'Descrição editada',
            'disponivel' => false,
        ]);
        $this->assertSame(200, $update['status']);

        $updated = $service->databaseRequest('GET', 'produtos', [
            'select' => '*',
            'id' => 'eq.' . $productId,
        ]);
        $this->assertSame('Descrição editada', $updated['data'][0]['descricao_curta']);
        $this->assertSame(0, (int) $updated['data'][0]['disponivel']);
    }

    public function testOrderNumberIsGeneratedByTheServerWithAGlobalSequence(): void
    {
        $numeros = [];
        foreach (['cliente-a', 'cliente-b'] as $cliente) {
            $this->database->table('perfis')->insert(['id' => $cliente, 'nome' => $cliente, 'email' => $cliente . '@exemplo.com', 'role' => 'cliente']);
            session()->set('tidb_user_id', $cliente);

            $result = (new TiDBDataService())->databaseRequest('POST', 'pedidos', [], [
                'numero_pedido' => 'DB-01-HACK', // o valor enviado pelo navegador é ignorado
                'valor_total'   => 10,
                'tipo_entrega'  => 'retirada',
            ]);

            $this->assertSame(201, $result['status']);
            $numeros[] = $result['data'][0]['numero_pedido'];
        }

        // Cada cliente só enxerga os próprios pedidos, mas a sequência é da loja toda.
        $this->assertMatchesRegularExpression('/^DB-01-[A-Z2-9]{4}$/', $numeros[0]);
        $this->assertMatchesRegularExpression('/^DB-02-[A-Z2-9]{4}$/', $numeros[1]);
    }

    public function testFuncionarioGerenciaLojaMasNaoPerfisNemApagaPedidoAlheio(): void
    {
        $this->database->table('perfis')->insertBatch([
            ['id' => 'func', 'nome' => 'Func', 'email' => 'func@example.com', 'role' => 'funcionario'],
            ['id' => 'outro', 'nome' => 'Outro', 'email' => 'outro@example.com', 'role' => 'cliente'],
        ]);
        $this->database->table('pedidos')->insert(['id' => 'p1', 'cliente_id' => 'outro', 'valor_total' => 50, 'status' => 'aguardando_confirmacao', 'pago' => 0]);
        session()->set('tidb_user_id', 'func');
        $service = new TiDBDataService();

        $this->assertSame(['p1'], array_column($service->databaseRequest('GET', 'pedidos', ['select' => '*'])['data'], 'id'));
        $this->assertSame(201, $service->databaseRequest('POST', 'produtos', [], ['id' => 'x', 'nome' => 'Bolo'])['status']);
        $this->assertSame(200, $service->databaseRequest('PATCH', 'pedidos', ['id' => 'eq.p1'], ['status' => 'confirmado', 'valor_total' => 1])['status']);
        $pedido = $this->database->table('pedidos')->where('id', 'p1')->get()->getRowArray();
        $this->assertSame('confirmado', $pedido['status']);
        $this->assertSame(50.0, (float) $pedido['valor_total']);

        $service->databaseRequest('DELETE', 'pedidos', ['id' => 'eq.p1']);
        $this->assertSame(1, $this->database->table('pedidos')->countAllResults());
        $this->assertSame(['func'], array_column($service->databaseRequest('GET', 'perfis', ['select' => 'id'])['data'], 'id'));
        $this->assertSame(403, $service->databaseRequest('DELETE', 'perfis', ['id' => 'eq.outro'])['status']);
    }

    public function testSoAdminEntraComoOutroUsuarioEConsegueVoltar(): void
    {
        $this->database->table('perfis')->insertBatch([
            ['id' => 'adm', 'nome' => 'Adm', 'email' => 'adm@example.com', 'role' => 'admin'],
            ['id' => 'adm2', 'nome' => 'Adm 2', 'email' => 'adm2@example.com', 'role' => 'admin'],
            ['id' => 'cli', 'nome' => 'Cli', 'email' => 'cli@example.com', 'role' => 'cliente'],
        ]);
        $auth = new TiDBAuthService();

        session()->set('tidb_user_id', 'cli');
        $this->assertSame(403, $auth->entrarComo('adm')['status']);
        $this->assertSame(403, $auth->voltarAoAdmin()['status']);

        session()->set('tidb_user_id', 'adm');
        $this->assertSame(403, $auth->entrarComo('adm2')['status']);
        $this->assertSame(200, $auth->entrarComo('cli')['status']);
        $this->assertSame('cli', $auth->currentUser()['id']);
        $this->assertTrue($auth->currentUser()['impersonado']);
        $this->assertSame(200, $auth->voltarAoAdmin()['status']);
        $this->assertSame('adm', $auth->currentUser()['id']);
        $this->assertArrayNotHasKey('impersonado', $auth->currentUser());

        // Admin rebaixado no meio do caminho perde a sessão emprestada.
        $auth->entrarComo('cli');
        $this->database->table('perfis')->where('id', 'adm')->update(['role' => 'cliente']);
        $this->assertNull($auth->currentUser());
    }

    private function logarCliente(string $id = 'cliente-1'): string
    {
        $this->database->table('perfis')->insert(['id' => $id, 'nome' => 'Cliente', 'email' => $id . '@example.com', 'role' => 'cliente']);
        session()->set('tidb_user_id', $id);
        return $id;
    }

    private function diaFuturo(int $dias = 5): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->modify("+{$dias} days")->format('Y-m-d');
    }

    public function testClienteNaoGravaItensDoNavegadorNemDataPassadaNemHorarioOcupado(): void
    {
        $this->logarCliente();
        $service = new TiDBDataService();

        $ok = $service->databaseRequest('POST', 'pedidos', [], [
            'data_agendada' => $this->diaFuturo(), 'horario_agendado' => '10:00', 'tipo_entrega' => 'entrega',
            'itens' => json_encode([['nome' => 'Bolo', 'preco' => 0.01, 'quantidade' => 1]]),
        ]);
        $this->assertSame(201, $ok['status']);
        $this->assertNull($ok['data'][0]['itens']);

        $ocupado = $service->databaseRequest('POST', 'pedidos', [], ['data_agendada' => $this->diaFuturo(), 'horario_agendado' => '10:00']);
        $this->assertSame(409, $ocupado['status']);

        $passado = $service->databaseRequest('POST', 'pedidos', [], ['data_agendada' => '2020-01-01', 'horario_agendado' => '11:00']);
        $this->assertSame(400, $passado['status']);

        $invalida = $service->databaseRequest('POST', 'pedidos', [], ['data_agendada' => '2030-02-31', 'horario_agendado' => '11:00']);
        $this->assertSame(400, $invalida['status']);
    }

    public function testClienteTemLimiteDePedidosNaoPagos(): void
    {
        $this->logarCliente();
        $service = new TiDBDataService();
        foreach (['09:00', '10:00', '11:00'] as $hora) {
            $this->assertSame(201, $service->databaseRequest('POST', 'pedidos', [], ['data_agendada' => $this->diaFuturo(), 'horario_agendado' => $hora])['status']);
        }
        $quarto = $service->databaseRequest('POST', 'pedidos', [], ['data_agendada' => $this->diaFuturo(), 'horario_agendado' => '12:00']);
        $this->assertSame(429, $quarto['status']);
    }

    public function testFotoDePerfilSoAceitaImagemDoProprioUsuario(): void
    {
        $id = $this->logarCliente();
        $service = new TiDBDataService();
        $propria = 'https://site.test/api/storage/public?bucket=fotos-perfil&path=' . $id . '/avatar_1.jpg';

        $this->assertSame(200, $service->databaseRequest('PATCH', 'perfis', ['id' => 'eq.' . $id], ['avatar_url' => $propria])['status']);
        $this->assertSame(200, $service->databaseRequest('PATCH', 'perfis', ['id' => 'eq.' . $id], ['avatar_url' => null])['status']);
        foreach ([
            'https://rastreador.example.com/pixel.gif',
            'javascript:alert(1)',
            'https://site.test/api/storage/public?bucket=fotos-perfil&path=outro-usuario/avatar.jpg',
        ] as $ruim) {
            $this->assertSame(400, $service->databaseRequest('PATCH', 'perfis', ['id' => 'eq.' . $id], ['avatar_url' => $ruim])['status'], $ruim);
        }
        $auth = (new TiDBAuthService())->auth('update', ['data' => ['avatar_url' => 'https://rastreador.example.com/x.gif']]);
        $this->assertSame(400, $auth['status']);
    }
}
