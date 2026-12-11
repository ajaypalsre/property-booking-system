document.querySelectorAll('.ajaxForm').forEach(form => {

    form.addEventListener('submit', async function(e) {

        e.preventDefault();

        const formData = new FormData(this);

        try {

            const response = await fetch('index.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            alert(data.message);

            if (data.status) {
                location.reload();
            }

        } catch (error) {

            console.log(error);
            alert('Something went wrong');

        }

    });

});