import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import './style.css'
// CSS gốc của toeicmaster, nạp sau style.css để thứ tự @layer đã được khai báo
import './styles/tm.css'

createApp(App).use(createPinia()).use(router).mount('#app')
