</main>

<footer class="site-footer">
    <p>bLogify is a student project by Lathursan for a university web programming assignment. It isn't connected to any other product called Blogify.</p>
    <p>An account here is only used to write posts and comments on this blog.</p>
    <p>© <?php echo date("Y"); ?> bLogify</p>
</footer>

<script>
document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
        const field = document.getElementById(button.getAttribute('aria-controls'));
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
</script>

</body>
</html>
