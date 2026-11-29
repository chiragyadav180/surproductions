(function () {
  const form = document.querySelector("[data-cms-editor]");
  if (!form) return;

  const reindex = () => {
    form.querySelectorAll("[data-repeat]").forEach((group) => {
      group.querySelectorAll("[data-item]").forEach((item, index) => {
        item.querySelectorAll("[name]").forEach((input) => {
          input.name = input.name.replace(/\[\d+\]/, "[" + index + "]");
        });
      });
    });
    const order = form.querySelector("[data-order]");
    if (!order) return;
    order.querySelectorAll("[data-order-item]").forEach((item, index) => {
      item.querySelectorAll("[name]").forEach((input) => {
        input.name = input.name.replace(/pageBlocks\[\d+\]/, "pageBlocks[" + index + "]");
      });
    });
  };

  form.addEventListener("click", (event) => {
    const add = event.target.closest("[data-add]");
    const remove = event.target.closest("[data-remove]");
    const move = event.target.closest("[data-move]");
    if (add) {
      const name = add.getAttribute("data-add");
      const template = document.getElementById("tpl-" + name);
      const list = form.querySelector('[data-repeat="' + name + '"]');
      if (!template || !list) return;
      const node = template.content.firstElementChild.cloneNode(true);
      list.appendChild(node);
      reindex();
    }
    if (remove) {
      remove.closest("[data-item], [data-order-item]")?.remove();
      reindex();
    }
    if (move) {
      const item = move.closest("[data-item], [data-order-item]");
      if (!item) return;
      const direction = move.getAttribute("data-move");
      const sibling = direction === "up" ? item.previousElementSibling : item.nextElementSibling;
      if (!sibling) return;
      if (direction === "up") item.parentNode.insertBefore(item, sibling);
      else item.parentNode.insertBefore(sibling, item);
      reindex();
    }
  });

  form.addEventListener("submit", reindex);
})();
