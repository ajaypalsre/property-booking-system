<?php

require_once '../config/auth.php';

requireAdmin();

?>

<!DOCTYPE html>
<html lang="en">


<body class="bg-light">

<?php

$pageTitle = 'Manage Properties';

require_once 'includes/header.php';

?>

<div class="container mt-4">

    <div class="d-flex justify-content-between mb-4">

        <h3>Manage Properties</h3>

        <button class="btn btn-primary"
                onclick="addProperty()">
            + Add Property
        </button>

    </div>

    <div id="message"></div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">

            <table class="table table-bordered align-middle">

                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="propertyTable"></tbody>

            </table>

        </div>
    </div>

</div>

<!-- Add / Edit Property Modal -->

<div class="modal fade" id="propertyModal" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <form id="propertyForm"
                  enctype="multipart/form-data">

                <div class="modal-header">

                    <h5 class="modal-title" id="modalTitle">
                        Add Property
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input type="hidden" name="id" id="id">

                    <div class="mb-3">
                        <label class="form-label">
                            Property Name
                        </label>

                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control"
                               required>
                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Property Image
                        </label>

                        <input type="file"
                               name="image"
                               id="image"
                               accept="image/jpeg,image/png,image/webp"
                               class="form-control">

                        <img id="preview"
                             class="mt-2 rounded"
                             width="120"
                             style="display:none;">

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea name="description"
                                  id="description"
                                  class="form-control"
                                  rows="4"
                                  required></textarea>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Status
                        </label>

                        <select name="status"
                                id="status"
                                class="form-select">

                            <option value="active">
                                Active
                            </option>

                            <option value="inactive">
                                Inactive
                            </option>

                        </select>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit"
                            class="btn btn-primary">
                        Save Property
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const propertyModal = new bootstrap.Modal(
    document.getElementById('propertyModal')
);

// Display response message
function showMessage(message, type = 'success') {

    const alert = $('<div>')
        .addClass('alert alert-' + type)
        .text(message);

    $('#message').empty().append(alert);
}

// Fetch all properties
function fetchProperties() {

    $.ajax({
        url: '../ajax/fetch-properties.php',
        type: 'GET',

        success: function(response) {
            $('#propertyTable').html(response);
        },

        error: function() {
            showMessage('Unable to load properties.', 'danger');
        }
    });
}

// Open add property modal
function addProperty() {

    $('#propertyForm')[0].reset();

    $('#id').val('');

    $('#modalTitle').text('Add Property');

    $('#image').prop('required', true);

    $('#preview').hide().removeAttr('src');

    propertyModal.show();
}

// Add or update property
$('#propertyForm').on('submit', function(e) {

    e.preventDefault();

    let formData = new FormData(this);

    let button = $(this).find('[type="submit"]');

    button.prop('disabled', true);

    $.ajax({

        url: '../ajax/save-property.php',

        type: 'POST',

        data: formData,

        contentType: false,

        processData: false,

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                propertyModal.hide();

                showMessage(response.message);

                fetchProperties();

            } else {

                alert(response.message);

            }
        },

        error: function() {
            alert('Something went wrong.');
        },

        complete: function() {
            button.prop('disabled', false);
        }

    });

});

// Edit property
function editProperty(id) {

    $.ajax({

        url: '../ajax/get-property.php',

        type: 'GET',

        data: {
            id: id,
            csrf_token: $('meta[name="csrf-token"]').attr('content')
        },

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                let property = response.data;

                $('#propertyForm')[0].reset();

                $('#modalTitle').text('Edit Property');

                $('#id').val(property.id);

                $('#name').val(property.name);

                $('#description').val(property.description);

                $('#status').val(property.status);

                $('#image').prop('required', false);

                $('#preview')
                    .attr('src', '../uploads/' + property.image)
                    .show();

                propertyModal.show();

            } else {

                alert(response.message);

            }
        },

        error: function() {
            alert('Unable to fetch property.');
        }

    });

}

// Delete property
function deleteProperty(id) {

    if (!confirm('Are you sure you want to delete this property?')) {
        return;
    }

    $.ajax({

        url: '../ajax/delete-property.php',

        type: 'POST',

        data: {id: id},

        dataType: 'json',

        success: function(response) {

            if (response.success) {

                showMessage(response.message);

                fetchProperties();

            } else {

                showMessage(response.message, 'danger');

            }
        },

        error: function() {
            showMessage('Unable to delete property.', 'danger');
        }

    });

}

// Preview selected image
$('#image').on('change', function() {

    const file = this.files[0];

    if (file) {

        const reader = new FileReader();

        reader.onload = function(e) {

            $('#preview')
                .attr('src', e.target.result)
                .show();

        };

        reader.readAsDataURL(file);
    }

});

// Load properties on page load
$(document).ready(function() {

    fetchProperties();

});

</script>

<?php require_once 'includes/footer.php'; ?>