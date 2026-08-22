</div>

<footer>

<p>
© <?php echo date("Y"); ?> bLogify. All Rights Reserved.
</p>

</footer>

<script>
function togglePassword(fieldId, el){
    const field = document.getElementById(fieldId);
    if(field.type === "password"){
        field.type = "text";
        el.textContent = "Hide";
    } else {
        field.type = "password";
        el.textContent = "Show";
    }
}
</script>

</body>
</html>