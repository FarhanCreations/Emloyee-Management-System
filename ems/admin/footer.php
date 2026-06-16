  </div><!-- end content-area -->
</div><!-- end main-content -->
<script>
// Mobile sidebar toggle
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}
// Auto-dismiss alerts
document.querySelectorAll('.alert').forEach(a => {
  setTimeout(() => { a.style.opacity='0'; a.style.transition='opacity 0.5s'; setTimeout(()=>a.remove(),500); }, 4000);
});
</script>
</body>
</html>
