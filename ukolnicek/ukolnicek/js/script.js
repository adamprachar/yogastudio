// Úkolníček - Interaktivní prvky a validace
document.addEventListener('DOMContentLoaded', () => {

  // 1. Validace přidání úkolu (Klientská strana)
  const taskForm = document.querySelector('form[action="akce.php"] input[name="nazev"]')?.closest('form');
  if (taskForm) {
      taskForm.addEventListener('submit', (e) => {
          const nazev = taskForm.querySelector('input[name="nazev"]').value.trim();
          
          if (nazev.length < 3) {
              e.preventDefault();
              alert('⚠️ Název úkolu musí mít alespoň 3 znaky.');
          }
      });
  }

  // 2. Potvrzení smazání (Zabránění nechtěnému kliknutí)
  const deleteButtons = document.querySelectorAll('.btn-delete');
  deleteButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
          if (!confirm('Opravdu chcete tento úkol smazat?')) {
              e.preventDefault();
          }
      });
  });

  // 3. Vizuální odezva při splnění (změna opacity ihned)
  const checkButtons = document.querySelectorAll('.check-btn');
  checkButtons.forEach(btn => {
      btn.addEventListener('click', function() {
          const card = this.closest('.task-card');
          if (card) {
              card.style.opacity = '0.5';
              card.style.transition = 'opacity 0.3s';
          }
      });
  });
});