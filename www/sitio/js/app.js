document.getElementById('btn')?.addEventListener('click', function(){
  document.getElementById('out').textContent = 'JS activo · ' + new Date().toLocaleTimeString();
});
