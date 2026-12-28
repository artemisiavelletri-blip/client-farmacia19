@extends('main')

@section('css')
	<style type="text/css">
		td {
			max-width: 400px!important;
		}
	</style>
@endsection

@section('content')
	<section class="content-section f19-page-list">
		<div class="feature-card">
			<div class="row align-items-center g-2 f19-product-toolbar">    
			    <!-- Titolo -->
			    <div class="col-12 col-md-2">
			        <h3 class="feature-title mb-0">Prodotti</h3>
			    </div>

			    <!-- Search -->
			    <div class="col-12 col-md-2">
			        <input type="text" class="form-control" id="search" placeholder="Cerca Prodotto">
			    </div>

			    <div class="col-12 col-md-1">
			        <select class="form-control" id="category_token">
			        	<option value="" @if(!$category_token) selected @endif>Tutti</option>
			        	@foreach($categories as $category)
			        		<option value="{{$category->token}}" @if($category_token == $category->token) selected @endif>{{$category->name}}</option>
			        	@endforeach
			        </select>
			    </div>

			    <div class="col-12 col-md-1">
			        <select class="form-control" id="stamp">
			        	<option value="all" @if(!$stamp) selected @endif>Tutti</option>
			        	<option value="sop_otc" @if($stamp == 'sop_otc') selected @endif>Sop/Otc</option>
			        	<option value="vet" @if($stamp == 'vet') selected @endif>Veterinario</option>
			        </select>
			    </div>

			    <div class="col-12 col-md-2 text-md-end">
			        <a href="/products/change/sop_otc" class="btn btn-info w-100 w-md-auto">
			            @if($sop_otc)
			            	Disabilita Sop/Otc
			            @else
			            	Abilita Sop/Otc
			            @endif
			        </a>
			    </div>

			    <div class="col-12 col-md-2 text-md-end">
			        <a href="/products/change/vet" class="btn btn-info w-100 w-md-auto">
			            @if($vet)
			            	Disabilita Veterinari
			            @else
			            	Abilita Veterinari
			            @endif
			        </a>
			    </div>

			    <!-- Bottone -->
			    <div class="col-12 col-md-2 text-md-end">
			        <a href="/products/createProduct" class="btn btn-primary w-100 w-md-auto">
			            Aggiungi Prodotto
			        </a>
			    </div>

			</div>
			<div id="products-wrapper">
	      		<div class="d-block d-md-none mt-15">
				    @foreach($products as $product)
				        <div class="card mb-3">
				            <div class="card-body">
				                <img src="{{asset('storage/' .$product->image)}}" width="80px" onerror="this.onerror=null;this.src='{{ addslashes(asset('/storage-admin/products/file-non-disponibile.jpg')) }}';">

				                <h5>{{ $product->name }}</h5>

				                <p>Prezzo: €{{number_format($product->price, 2, '.', '')}}</p>
				                <p>Prezzo Scontato: @if($product->discountPrice != 0)
						      				€{{number_format($product->discountPrice, 2, '.', '')}}
						      			@else
						      				-
						      			@endif</p>
				                <p>Giacenza: {{ $product->stock }}</p>

				                <a class="btn btn-outline-secondary" href="{{ route('f19.products.preview', $product->id) }}" target="_blank" rel="noopener noreferrer">Scheda ↗</a>
                                <button type="button" class="btn btn-primary edit" data-id="{{$product->id}}">Modifica</button>
								<button type="button" class="btn btn-danger delete" data-id="{{$product->id}}">Elimina</button>
				            </div>
				        </div>
				    @endforeach
				</div>

				<div class="d-none d-md-block">
				    <div class="f19-table-scroll"><table class="table mt-50">
					  	<thead>
					    	<tr>
					      		<th scope="col">IMMAGINE</th>
					      		<th scope="col">NOME</th>
					      		<th scope="col">PREZZO</th>
					      		<th scope="col">PREZZO SCONTATO</th>
					      		<th scope="col">GIACENZA</th>
					      		<th scope="col">AZIONE</th>
					    	</tr>
					  	</thead>
					  	<tbody id="products-table-body">
					  		@forelse($products as $product)
						    	<tr class="tableRow product-{{$product->id}}">
						      		<td class="imgProducts"><img src="{{asset('storage/' .$product->image)}}" width="80px" onerror="this.onerror=null;this.src='{{ addslashes(asset('/storage-admin/products/file-non-disponibile.jpg')) }}';"></td>
						      		<td>{{$product->name}}</td>
						      		<td>€{{number_format($product->price, 2, '.', '')}}</td>
						      		<td>
						      			@if($product->discountPrice != 0)
						      				€{{number_format($product->discountPrice, 2, '.', '')}}
						      			@else
						      				-
						      			@endif
						      		</td>
						      		<td>{{$product->stock}}</td>
						      		<td>
										<a class="btn btn-outline-secondary" href="{{ route('f19.products.preview', $product->id) }}" target="_blank" rel="noopener noreferrer">Scheda ↗</a>
                                <button type="button" class="btn btn-primary edit" data-id="{{$product->id}}">Modifica</button>
										<button type="button" class="btn btn-danger delete" data-id="{{$product->id}}">Elimina</button>
						      		</td>
						    	</tr>
						    @empty
								<tr>
								    <td colspan="6">Nessun prodotto trovato</td>
								</tr>
							@endforelse
					  	</tbody>
					</table></div>
				</div>
	      		<div class="mt-30">
				    {{ $products->links('pagination::bootstrap-5') }}
				</div>
			</div>
		</div>
    </section>

@endsection

@section('js')
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<script type="text/javascript">

		$(document).on('click', '.edit', function () {
		    var productId = $(this).attr('data-id');
		    var url = '/products/editProduct/' + productId;
		    window.open(url, '_blank');
		});

		$(document).on('click', '.delete', function () {
			let id = $(this).data('id');

	        Swal.fire({
			  	title: "Sei sicuro di voler eliminare questo prodotto?",
			  	icon: "warning",
			  	showCancelButton: true,
			  	confirmButtonText: "Elimina"
			}).then((result) => {
			  	if (result.isConfirmed) {
			  		$.ajax({
		                url: '/products/deleteProduct/' + id,
		                type: 'DELETE',
		                data: {
		                    _token: '{{ csrf_token() }}'
		                },
		                success: function(response) {
		                    if(response.success) {
		                    	Swal.fire({
								  	title: response.message,
								  	icon: "success",
								});
		                        // Rimuove la riga dalla tabella
		                        $('.product-' + id).remove();
		                    }
		                },
		                error: function(xhr) {
		                	Swal.fire({
							  	title: "Errore! Impossibile eliminare il prodotto.",
							  	icon: "warning",
							});
		                }
		            });
			  	}
			});
		});


		function updateProducts() {
            // Prendi valori filtri
            let search = $('#search').val();
            let stamp = $('#stamp').val();
            let category_token = $('#category_token').val();
            console.log(stamp);

            // Costruisci query string
            let params = new URLSearchParams();
            if (search) params.set('search', search);
            params.set('stamp', stamp);
            params.set('category_token', category_token);

            // Aggiorna la barra dell’indirizzo
            let newUrl = window.location.pathname + '?' + params.toString();
            history.replaceState(null, '', newUrl);

            // Richiesta AJAX
            $.get(window.location.pathname, params.toString(), function (data) {
                $('#products-wrapper').html($(data).find('#products-wrapper').html());
                $('html, body').animate({
                    scrollTop: 0
                }, 300);
            });
        }

        // Ricerca al keyup
        $('#search').on('keyup', function () {
            updateProducts();
        });

        $('#stamp').on('change', function () {
            updateProducts();
        });

        $('#category_token').on('change', function () {
            updateProducts();
        });

        $(document).ready(function(){
        	const params = new URLSearchParams(window.location.search);
			const search = params.get('search');
			$('#search').val(search);
        });

	</script>

@endsection