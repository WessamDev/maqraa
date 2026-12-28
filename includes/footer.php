</div></div>
<script src="../includes/js/bootstrap.bundle.min.js"></script>
<script>
const s=document.getElementById('tblSearch');
if(s){s.addEventListener('input',()=>{const q=s.value.trim().toLowerCase();
  document.querySelectorAll('#dataTable tbody tr').forEach(r=>{r.style.display=r.textContent.toLowerCase().includes(q)?'':'none'})})}
</script>


</body></html>
