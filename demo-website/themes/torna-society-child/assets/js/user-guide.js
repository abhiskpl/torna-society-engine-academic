(() => {
  const picker = document.querySelector('[data-guide-role-picker]');
  if (!picker) return;
  const matrices = document.querySelectorAll('[data-guide-matrix]');
  const panels = document.querySelectorAll('[data-guide-role-panel]');
  const analytics = document.querySelector('[data-guide-analytics]');
  const ownerInfo = document.querySelector('[data-guide-owner-info]');
  const updateRole = () => {
    const role = picker.value;
    panels.forEach((panel) => { panel.hidden = panel.dataset.guideRolePanel !== role; });
    matrices.forEach((table) => {
      table.dataset.selectedRole = role;
      table.querySelectorAll('[data-role-col]').forEach((cell) => cell.classList.toggle('is-selected', cell.dataset.roleCol === role));
    });
    const ownerSelected = role === 'owner';
    if (analytics) analytics.hidden = ownerSelected;
    if (ownerInfo) ownerInfo.hidden = !ownerSelected;
  };
  picker.addEventListener('change', updateRole);
  updateRole();
})();