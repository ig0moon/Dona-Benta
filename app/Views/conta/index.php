<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
  <link rel="stylesheet" href="<?= base_url('css/pagamentos.css?v=3.2') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
  <div class="container container-painel">
    <div class="conta-layout" id="contaLayout">
      <div class="spinner"></div>
    </div>
  </div>
  <?= $this->include('layouts/modal_pix') ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
  <script src="<?= base_url('js/pagamentos.js?v=5.7') ?>"></script>
  <script src="<?= base_url('js/dropdown-filtro.js?v=1.1') ?>"></script>
  <script src="<?= base_url('js/calendario.js?v=1.0') ?>"></script>
  <script src="<?= base_url('js/relatorio-financeiro.js?v=1.2') ?>"></script>
  <script src="<?= base_url('js/relatorio-entrega.js?v=1.7') ?>"></script>
  <script src="<?= base_url('js/conta.js?v=7.9') ?>"></script>
<?= $this->endSection() ?>
