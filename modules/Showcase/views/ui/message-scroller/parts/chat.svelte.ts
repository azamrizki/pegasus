/**
 * define import
 */
import { onDestroy } from 'svelte';

/**
 * define types
 *
 * Stand-in for the docs' scripted AI SDK chat (`createChat()` from @shadcn/helpers + `useChat` from
 * @ai-sdk/react, neither of which the project has): the same chainable script, and a session that sends
 * the next scripted user message and streams the scripted reply word by word.
 */
export interface ChatMessage {
    id: string;
    role: 'user' | 'assistant';
    text: string;
}

export type ChatStatus = 'ready' | 'submitted' | 'streaming';

interface ChatTurn {
    message: ChatMessage;
    /** delay before the turn starts streaming */
    sleep: number;
}

/**
 * define export
 */

/**
 * the text of a message (the docs' getMessageText)
 */
export function getMessageText(message: ChatMessage): string {
    return message.text;
}

/**
 * a message's text cut to 42 characters for menus and outlines
 */
export function getTrimmedMessageText(message: ChatMessage): string {
    const text = getMessageText(message);

    return text.length > 42 ? `${text.slice(0, 39)}...` : text;
}

/**
 * a message's text split into trimmed, non-empty paragraphs
 */
export function getParagraphs(text: string): string[] {
    return text
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.trim())
        .filter(Boolean);
}

/**
 * a deterministic conversation: chain turns, then read them back or stream them through a session
 */
export class ScriptedChat {
    #turns: ChatTurn[] = [];
    #pendingSleep = 0;

    /**
     * script a user turn
     */
    user(text: string, options: { id?: string } = {}): this {
        return this.#push('user', text, options.id);
    }

    /**
     * script an assistant turn
     */
    assistant(text: string, options: { id?: string } = {}): this {
        return this.#push('assistant', text, options.id);
    }

    /**
     * delay the next turn's stream
     */
    sleep(delayMs: number): this {
        this.#pendingSleep += delayMs;
        return this;
    }

    /**
     * copies of the first `count` messages (all when omitted)
     */
    get(count?: number): ChatMessage[] {
        return this.#turns.slice(0, count ?? this.#turns.length).map((turn) => ({ ...turn.message }));
    }

    /**
     * the next scripted user message after the transcript, or null when none remain
     */
    next(messages: readonly ChatMessage[]): ChatMessage | null {
        const last = messages.at(-1);
        const start = last ? this.#turns.findIndex((turn) => turn.message.id === last.id) + 1 : 0;
        const turn = this.#turns.slice(start).find((candidate) => candidate.message.role === 'user');

        return turn ? { ...turn.message } : null;
    }

    /**
     * the scripted assistant reply that follows a user message
     */
    replyTo(messageId: string): ChatTurn | null {
        const index = this.#turns.findIndex((turn) => turn.message.id === messageId);
        const turn = this.#turns[index + 1];

        return index !== -1 && turn?.message.role === 'assistant' ? turn : null;
    }

    /**
     * append a turn, taking the pending sleep
     */
    #push(role: ChatMessage['role'], text: string, id?: string): this {
        this.#turns.push({
            message: { id: id ?? `message-${this.#turns.length + 1}`, role, text },
            sleep: this.#pendingSleep,
        });
        this.#pendingSleep = 0;

        return this;
    }
}

/**
 * the live transcript of a scripted chat (the docs' useChat): sending appends the user message, waits for
 * the scripted sleep, then streams the reply one word every `delayMs`
 */
export class ChatSession {
    messages: ChatMessage[] = $state([]);
    status: ChatStatus = $state('ready');

    #chat: ScriptedChat;
    #delayMs: number;
    #run = 0;

    constructor(chat: ScriptedChat, messages: ChatMessage[], delayMs = 50) {
        this.#chat = chat;
        this.#delayMs = delayMs;
        this.messages = messages.map((message) => ({ ...message }));
    }

    /**
     * replace the transcript, stopping any stream in flight
     */
    setMessages(messages: ChatMessage[]): void {
        this.#run += 1;
        this.messages = messages.map((message) => ({ ...message }));
        this.status = 'ready';
    }

    /**
     * stop any stream in flight
     */
    stop(): void {
        this.#run += 1;
    }

    /**
     * send a user message and stream the scripted reply
     */
    async sendMessage(message: ChatMessage): Promise<void> {
        const run = ++this.#run;
        const reply = this.#chat.replyTo(message.id);

        this.messages.push({ ...message });
        this.status = 'submitted';

        if (!reply) {
            this.status = 'ready';
            return;
        }

        await wait(reply.sleep);
        if (run !== this.#run) return;

        this.status = 'streaming';
        this.messages.push({ ...reply.message, text: '' });

        const streamed = this.messages[this.messages.length - 1];

        for (const delta of reply.message.text.match(/\S+\s*/g) ?? [reply.message.text]) {
            await wait(this.#delayMs);
            if (run !== this.#run) return;

            streamed.text += delta;
        }

        this.status = 'ready';
    }
}

/**
 * a chat session that stops streaming when the calling component is destroyed
 */
export function useChat(
    chat: ScriptedChat,
    { messages, delayMs }: { messages: ChatMessage[]; delayMs?: number },
): ChatSession {
    const session = new ChatSession(chat, messages, delayMs);

    onDestroy(() => session.stop());

    return session;
}

/**
 * resolve after `delayMs`
 */
function wait(delayMs: number): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, delayMs));
}
