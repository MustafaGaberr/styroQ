<template>
    <layout-default>
        <div class="page-content">
            <div class="container-fluid">
                <ImageModal ref="ImageModal" :fetchData="fetchData"/>
                
                <!-- start page title -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">{{product?product.name:''}}</h4>
                            <div class="page-title-right">
                                <button type="button" @click="$refs.ImageModal.create($route.params.product_id)" class="btn btn-success waves-effect waves-light me-2">
                                    <i class="fa-regular fa-images"></i> {{$t('public.addImage')}}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- end page title -->
                <div class="row" v-if="images.length"> 
                    <div class="col-md-3 col-6" v-for="image in images">
                        <div class="card">
                            <div class="card-body text-center">
                                <img :src="'/'+STORAGE_PATH+'/images/shop_products/'+image.image" class="img-fluid w-100" alt="Responsive image">
                                
                                <button type="button" @click="$refs.ImageModal.destroy(image.id)" class="btn btn-outline-danger waves-light mt-2 me-2">
                                    <i class="fa-duotone fa-solid fa-trash"></i> {{$t('public.delete')}}
                                </button>
                                
                            </div>
                        </div>
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->
            </div>
            <!-- container-fluid -->
        </div>
    </layout-default>
</template>
<script>
import LayoutDefault from '../../layouts/App.vue';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import ImageModal from '../../Components/Modals/Shop/Product/Image.vue';

///////////////////////////////
export default {
    components: { LayoutDefault,ImageModal },
    data() {
        return { 
            images: [],
            product: null,
            loader: false,
            STORAGE_PATH: '',
            
        }
    },
    created() {
        this.STORAGE_PATH = import.meta.env.VITE_STORAGE_PATH || 'storages'
        this.fetchData();
    },
    methods: {
        fetchData() {
            this.product = null;
            this.loader = true;
            this.$axios.get('shop_products/'+this.$route.params.product_id).then(({ data }) => {
                this.product = data.success.product;
                this.images = data.success.images;
            }).finally(() => this.loader = false);
        },
    },
}
</script>
