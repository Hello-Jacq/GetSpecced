const toggle = document.querySelector(".menu-toggle");
const menu = document.querySelector("#primary");
const mobile = window.matchMedia("(max-width: 48rem)");
function setOpen(open) {
  toggle.setAttribute("aria-expanded", String(open));
  menu.hidden = mobile.matches && !open;
}
function syncMenu() {
  toggle.hidden = !mobile.matches;
  setOpen(false);
}
toggle.addEventListener("click", () => setOpen(menu.hidden));
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && mobile.matches && !menu.hidden) {
    setOpen(false);
    toggle.focus();
  }
});
mobile.addEventListener("change", syncMenu);
syncMenu();
