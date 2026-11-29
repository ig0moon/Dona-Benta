<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
  <link rel="stylesheet" href="<?= base_url('css/pagamentos.css?v=3.2') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
  <section class="pagina-header">
    <div class="container">
      <span class="eyebrow">Finalizar pedido</span>
      <h1>Agende seu pedido</h1>
      <p>Escolha entre retirada na loja ou entrega, o melhor dia e horário para você.</p>
    </div>
  </section>

  <main class="container">
    <div class="etapas">
      <div class="etapa concluida"><span class="material-symbols-outlined">shopping_bag</span> Carrinho</div>
      <div class="etapa ativa"><span class="material-symbols-outlined">event</span> Agendamento e Pagamento</div>
      <div class="etapa"><span class="material-symbols-outlined">receipt_long</span> Confirmação</div>
    </div>

    <div class="checkout-layout" id="checkoutLayout">
      <div class="spinner"></div>
    </div>
  </main>

  <?= $this->include('layouts/modal_pix') ?>

  <!-- Modal de Recibo e Confirmação -->
  <div class="recibo-overlay" id="reciboOverlay" role="dialog" aria-modal="true" aria-labelledby="reciboTitulo">
    <div class="recibo-cartao">
      <div class="recibo-topo">
        <span class="material-symbols-outlined">task_alt</span>
        <h2 id="reciboTitulo" style="font-size: 1.4rem;">Pedido registrado!</h2>
        <p style="color: var(--marrom-claro); font-size: 0.9rem;">Confira o recibo abaixo e confirme pelo WhatsApp.</p>
      </div>
      <div id="reciboConteudo"></div>
      <div class="recibo-acoes">
        <a href="#" id="btnWhatsapp" class="btn btn-whatsapp btn-bloco" target="_blank" rel="noopener noreferrer">
          <svg class="icone-whatsapp-svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg"><path d="M11.42 9.49c-.19-.09-1.1-.54-1.27-.61s-.29-.09-.42.1-.48.6-.59.73-.21.14-.4 0a5.13 5.13 0 0 1-1.49-.92 5.25 5.25 0 0 1-1-1.29c-.11-.18 0-.28.08-.38s.18-.21.28-.32a1.39 1.39 0 0 0 .18-.31.38.38 0 0 0 0-.33c0-.09-.42-1-.58-1.37s-.3-.32-.41-.32h-.4a.72.72 0 0 0-.5.23 2.1 2.1 0 0 0-.65 1.55A3.59 3.59 0 0 0 5 8.2 8.32 8.32 0 0 0 8.19 11c.44.19.78.3 1.05.39a2.53 2.53 0 0 0 1.17.07 1.93 1.93 0 0 0 1.26-.88 1.67 1.67 0 0 0 .11-.88c-.05-.07-.17-.12-.36-.21z"></path><path d="M13.29 2.68A7.36 7.36 0 0 0 8 .5a7.44 7.44 0 0 0-6.41 11.15l-1 3.85 3.94-1a7.4 7.4 0 0 0 3.55.9H8a7.44 7.44 0 0 0 5.29-12.72zM8 14.12a6.12 6.12 0 0 1-3.15-.87l-.22-.13-2.34.61.62-2.28-.14-.23a6.18 6.18 0 0 1 9.6-7.65 6.12 6.12 0 0 1 1.81 4.37A6.19 6.19 0 0 1 8 14.12z"></path></svg>
          Confirmar no WhatsApp
        </a>
        <a href="<?= base_url('conta?aba=pedidos') ?>" class="btn btn-outline btn-bloco" id="btnVerPedidos">
          Ver meus pedidos
        </a>
      </div>
    </div>
  </div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
  <script src="<?= base_url('js/pagamentos.js?v=5.7') ?>"></script>
  <script src="<?= base_url('js/pedidos.js?v=5.5') ?>"></script>
<?= $this->endSection() ?>
