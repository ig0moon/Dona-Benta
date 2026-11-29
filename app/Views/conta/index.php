<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
  <div class="container container-painel">
    <div class="conta-layout" id="contaLayout">
      <div class="spinner"></div>
    </div>
  </div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
  <script src="<?= base_url('js/dropdown-filtro.js?v=1.1') ?>"></script>
  <script src="<?= base_url('js/calendario.js?v=1.0') ?>"></script>
  <script src="<?= base_url('js/relatorio-financeiro.js?v=1.2') ?>"></script>
  <script src="<?= base_url('js/relatorio-entrega.js?v=1.7') ?>"></script>
  <script src="<?= base_url('js/conta.js?v=7.5') ?>"></script>
<?= $this->endSection() ?>
