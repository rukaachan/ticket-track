import { ref, type Ref } from 'vue'

export function useReplyComposer(
  message: Ref<string>,
  replyTextarea: Ref<HTMLTextAreaElement | null>,
  sendReply: () => Promise<void>,
  onAttach?: () => void,
) {
  const composerNotice = ref('')

  function clearComposerNotice() {
    composerNotice.value = ''
  }

  function applyInlineFormat(prefix: string, suffix = prefix) {
    const textarea = replyTextarea.value
    if (!textarea) {
      message.value = `${message.value}${prefix}${suffix}`
      return
    }

    const start = textarea.selectionStart ?? 0
    const end = textarea.selectionEnd ?? 0
    const selected = message.value.slice(start, end)
    const inserted = `${prefix}${selected}${suffix}`
    message.value = `${message.value.slice(0, start)}${inserted}${message.value.slice(end)}`

    requestAnimationFrame(() => {
      textarea.focus()
      const cursorStart = start + prefix.length
      const cursorEnd = cursorStart + selected.length
      textarea.setSelectionRange(cursorStart, cursorEnd)
    })
  }

  function applyListFormat() {
    const textarea = replyTextarea.value
    const start = textarea?.selectionStart ?? 0
    const end = textarea?.selectionEnd ?? 0
    const selected = message.value.slice(start, end).trim()
    const listBody = selected || 'Item daftar'
    const normalized = listBody
      .split('\n')
      .map((line) => `- ${line.replace(/^- /, '')}`)
      .join('\n')

    message.value = `${message.value.slice(0, start)}${normalized}${message.value.slice(end)}`
    requestAnimationFrame(() => {
      if (!replyTextarea.value) {
        return
      }
      const cursor = start + normalized.length
      replyTextarea.value.focus()
      replyTextarea.value.setSelectionRange(cursor, cursor)
    })
  }

  function onAttachFile() {
    clearComposerNotice()
    if (onAttach) {
      onAttach()
      return
    }

    composerNotice.value = 'Unggah lampiran belum tersedia di versi ini.'
  }

  async function handleComposerShortcut(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
      event.preventDefault()
      await sendReply()
    }
  }

  return {
    composerNotice,
    clearComposerNotice,
    applyInlineFormat,
    applyListFormat,
    onAttachFile,
    handleComposerShortcut,
  }
}
