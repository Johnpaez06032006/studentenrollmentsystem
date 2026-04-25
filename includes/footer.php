
  </div><!-- /page-body -->
</div><!-- /main-content -->

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <h3> Delete Record</h3>
    <p>Are you sure you want to delete <strong id="deleteItemName">this record</strong>? This action cannot be undone.</p>
    <div class="modal-actions">
      <button class="btn btn-secondary" onclick="closeModal()">Cancel</button>
      <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Yes, Delete</a>
    </div>
  </div>
</div>

<script src="<?= $root ?>assets/js/main.js"></script>
</body>
</html>
