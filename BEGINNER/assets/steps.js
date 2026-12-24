/* The box of a step is stored as soon as it is ticked, and the steps are drawn again in place, so
   that the page does not jump. Without an answer, the form is sent the usual way. */
document.addEventListener('change', function (event) {
    var form = event.target.closest('.bgn-check');
    if (!form) return;
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
        .then(function (answer) { return answer.text(); })
        .then(function (html) {
            var steps = new DOMParser().parseFromString(html, 'text/html').querySelector('#bgn .bgn-steps');
            if (!steps) throw new Error('no steps');
            var name = form.elements.step.value;
            document.querySelector('#bgn .bgn-steps').replaceWith(steps);
            var same = steps.querySelector('.bgn-check input[value="' + name + '"]');
            if (same) same.form.elements.on.focus();
        })
        .catch(function () { form.submit(); });
});
