<div id="modal_more_description" class="modal fade" tabindex="-1" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bolder modal-title"> Agregar descripcion</h2>
                <div class="btn btn-icon btn-active-icon-primary" data-bs-dismiss="modal">
                    <span class="svg-icon svg-icon-1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none">
                            <rect opacity="0.5" x="6" y="17.3137" width="16" height="2"
                                rx="1" transform="rotate(-45 6 17.3137)" fill="black"></rect>
                            <rect x="7.41422" y="6" width="16" height="2" rx="1"
                                transform="rotate(45 7.41422 6)" fill="black"></rect>
                        </svg>
                    </span>
                </div>
            </div>

            <div class="modal-body">
                <div class="mb-6" id="body_more_description">
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="col-auto text-center">
                            <a id="add_new_name_price" class="btn btn-light-info primary btn-icon "> <i
                                    class="fas fa-plus-circle"></i> </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light " data-bs-dismiss="modal">Cerrar</button>
                <a onclick="guardarNameAndPrice()" class="btn btn-primary">Guardar</a>
            </div>
        </div>
    </div>
</div>

<div class="" style="display: none" id="esquema">
    <div class="row description_more">
        <div class="col-md-6">
            <div class="form-group mb-4">
                <label for="" class="form-label required"> Nombre: </label>
                <input type="text" class="form-control form-control-solid"
                    placeholder="Ej. Pollo, Pernos, Arroz, etc." name="description_name" required autocomplete="off">
            </div>
        </div>
        <div class="col-md-5">
            <div class="form-group mb-4">
                <label for="" class="form-label required"> Precio: </label>
                <input type="text" inputmode="decimal" data-money-scale="6" class="form-control form-control-solid" value="0"
                    placeholder="Ingrese un precio (hasta 6 decimales)" name="price_description" required autocomplete="off">
            </div>
        </div>
        <div class="col-md-1 align-self-end text-end mb-4">
            <a class="btn btn-icon btn-light-danger btn-sm" onclick="removeParent(this)">
                <i class="fas fa-trash"></i>
            </a>
        </div>
    </div>
</div>
@push('js')
    <script>
        let more_description_list = [];
        let more_description_amount = '';
        function removeParent(element) {
            console.log($(this).closest('div.description_more'));
            $(element).closest('div.description_more').remove();
        }
        $('a[name="removeParent"]').click(function() {
            console.log($(this).closest('div.description_more'));
            $(this).closest('div.description_more').remove();
        });
        $('#add_new_name_price').click(function() {
            var clone = $('#esquema').html();
            $('#body_more_description').append(clone);
        });

        function guardarNameAndPrice() {
            const details = [];
            let total = 0n;
            for (const row of document.querySelectorAll('#body_more_description .description_more')) {
                const name = row.querySelector('[name="description_name"]').value;
                const price = MoneyInput.read(row.querySelector('[name="price_description"]'));
                if (name.trim() === '') {
                    toastr.error('El campo nombre no debe estar vacío.', 'Datos incorrectos.');
                    return;
                }
                const units = parseBookDecimal(price, 6, 24);
                if (units === null || units === 0n) {
                    toastr.error('Ingrese un precio mayor a cero, con hasta seis decimales.', 'Datos incorrectos.');
                    return;
                }
                details.push({name, price});
                total += units;
            }

            // Sum millionths first, then round half-up once to cents.
            const cents = (total + 5000n) / 10000n;
            if (cents > maxMovementCents) {
                toastr.error('El total excede el rango permitido.', 'Datos incorrectos.');
                return;
            }
            if (details.length > 0 && cents === 0n) {
                toastr.error('El total debe ser al menos 0.01.', 'Datos incorrectos.');
                return;
            }

            more_description_list = details;
            more_description_amount = formatBookDecimal(cents, 2);
            $('#more_description').val(details.map(detail => `${detail.name} ( ${MoneyInput.format(detail.price, 6)} )`).join(', '));
            MoneyInput.set(document.getElementById('amount'), more_description_amount);
            $('#modal_more_description').modal('hide');
        }
    </script>
@endpush
