<script setup lang="ts">
import { formatDate, type AttemptRow } from './types'

defineProps<{ rows: AttemptRow[] }>()
</script>

<template>
  <div class="panel overflow-x-auto">
    <table v-if="rows.length" class="w-full text-left text-sm">
      <tbody class="divide-y divide-line">
        <tr v-for="a in rows" :key="a.id">
          <td v-if="a.user" class="px-4 py-3"><RouterLink :to="`/admin/nguoi-dung/${a.user.id}`" class="font-semibold text-brand-700">{{ a.user.name }}</RouterLink></td>
          <td class="px-4 py-3">{{ a.test }}</td>
          <td class="px-4 py-3 whitespace-nowrap">{{ a.correct }}/{{ a.total }} đúng<template v-if="a.score"> · {{ a.score }} điểm</template></td>
          <td class="px-4 py-3 text-right whitespace-nowrap text-fg2">{{ formatDate(a.submitted_at) }}</td>
        </tr>
      </tbody>
    </table>
    <p v-else class="p-5 text-sm text-fg2">Chưa có bài nào được nộp.</p>
  </div>
</template>
