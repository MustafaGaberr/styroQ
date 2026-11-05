<template>
  <MyLayout>
    <div class="page-content">
      <div class="container-fluid">
        
        <!-- start page title -->
        <div class="row">
          <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
              <h4 class="mb-0">{{$t('home.title')}}</h4>
              <!-- <p>{{ $t(`locale.en`) }}</p> -->
            </div> 
          </div> 
        </div>
        <!-- end page title -->
        <div class="row mt-5">
        <div class="offset-md-3 col-md-6 col-12" style="text-align: center;">
          <img :src="'/assets/images/logo.png'" class="w-100" style="opacity: 0.5;">
        </div>
        </div>
      </div> <!-- container-fluid -->
    </div>
  </MyLayout>
</template>


<script>
import MyLayout from '../../layouts/App.vue';
import VueCountUp from 'vue-countup-v3'
// import { useI18n } from 'vue-i18n'

import { UseAuthStore } from '../../stores/auth';
import { mapState } from 'pinia'

export default {
  // setup() {
  //   const { t } = useI18n()
  //   return { t }
  // },
  components: {MyLayout,VueCountUp},
  computed: {
    ...mapState(UseAuthStore, {user:'user'})
  },
  mounted() {},
  data() {
    return {
      totals:[],
    };
  },  
  
  created() {
    this.fetchData();
  },
  methods: {
    fetchData() {
      this.$axios.get('home').then(({data}) => {
        this.totals=data.success;
      });  
    },
    
  },
};
</script>
<!-- <style scoped> @import "./home.css"; </style> -->
