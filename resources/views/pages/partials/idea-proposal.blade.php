<dialog class="idea-proposal" x-ref="proposal" aria-labelledby="idea-proposal-title">
    <h3 id="idea-proposal-title" class="sr-only">Proposal letter</h3>
    <div class="idea-letter-layout">
        <article class="idea-letter-paper">
            <div class="idea-letter-meta">
                <span>Reference assigned on submission</span>
                <span x-text="'Date: ' + proposalDate"></span>
            </div>
            <template x-if="draft.letter_text === null">
                <div>
                    <p>To<br>The Deputy Director, Innovation Wing<br>UGV Research, Innovation &amp; Consultation Hub (RICH)<br>University of Global Village, Barishal</p>
                    <p><strong x-text="proposalSubject"></strong></p>
                    <p>Dear Sir/Madam,</p>
                    <p x-text="proposalIntroduction"></p>
                    <p><strong>Problem:</strong> <span x-text="draft.problem"></span></p>
                    <p><strong>Our solution:</strong> <span x-text="draft.solution"></span></p>
                    <p x-show="draft.beneficiaries || draft.progress"><span x-show="draft.beneficiaries"><strong>Who will use it:</strong> <span x-text="draft.beneficiaries"></span>. </span><span x-show="draft.progress"><strong>Current stage:</strong> <span x-text="draft.progress"></span>.</span></p>
                    <p x-show="draft.novelty"><strong>What is new:</strong> <span x-text="draft.novelty"></span></p>
                </div>
            </template>
            <p class="idea-letter-custom" x-show="draft.letter_text !== null" x-text="draft.letter_text"></p>

            <div x-show="proposalItems.length">
                <p><strong>Money needed for a prototype (estimate):</strong></p>
                <table class="idea-letter-budget">
                    <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Total (Tk)</th></tr></thead>
                    <tbody>
                        <template x-for="(item, index) in proposalItems" :key="index">
                            <tr><td x-text="item.name"></td><td x-text="item.quantity"></td><td x-text="formatMoney(itemTotal(item))"></td></tr>
                        </template>
                    </tbody>
                    <tfoot><tr><th scope="row" colspan="2">Total</th><td x-text="formatMoney(total)"></td></tr></tfoot>
                </table>
            </div>
            <p x-show="proposalSupport" x-text="proposalSupport"></p>
            <p>We confirm this is our own idea. We request that you review it and, if suitable, support us in building the prototype under a written agreement.</p>
            <p class="idea-letter-signature">Sincerely,<br><strong x-text="draft.name"></strong><br><span x-show="proposalTeam" x-text="'Team: ' + proposalTeam"></span></p>
        </article>

        <div class="idea-letter-sidebar">
            <section class="idea-letter-options">
                <div class="idea-letter-options-heading">
                    <h4>Letter options</h4>
                    <button type="button" aria-label="Close proposal preview" @click="$refs.proposal.close()">×</button>
                </div>
                <button class="idea-button" type="button" @click="editProposal()" x-text="editingLetter ? 'Done editing' : 'Edit the letter text'"></button>
                <div class="idea-letter-edit" x-show="editingLetter">
                    <label>Letter text<textarea x-ref="letterEditor" x-model="letterEditor" @input="draft.letter_text = $event.target.value.trim() || null" rows="9" maxlength="30000"></textarea></label>
                    <button type="button" class="idea-button" @click="draft.letter_text = null; editingLetter = false; save()">Use generated text</button>
                </div>
                <button class="idea-button" type="button" @click="window.print()">Save as PDF</button>
                <button class="idea-button" type="button" @click="$refs.signedLetter.click()">Upload my own signed letter instead</button>
                <input class="hidden" type="file" x-ref="signedLetter" name="signed_letter" accept=".pdf,.jpg,.jpeg,.png" @change="pickSignedLetter()">
                <input type="hidden" name="letter_text" :value="draft.letter_text ?? generatedLetterText">
                <p class="idea-note" x-show="signedLetterName">
                    <span x-text="signedLetterName"></span>
                    <button type="button" class="underline" @click="$refs.signedLetter.value = ''; signedLetterName = ''">Remove</button>
                </p>
                <p role="alert" class="text-red-700" x-show="signedLetterError" x-text="signedLetterError"></p>
                <button class="idea-button idea-primary" type="submit">Send my idea</button>
            </section>

            <section class="idea-letter-next">
                <p class="idea-letter-kicker">After pressing send</p>
                <span class="idea-letter-check" aria-hidden="true"><x-ui-icon name="check" class="h-5 w-5" /></span>
                <h4>You’ll get a submission reference</h4>
                <p lang="bn">জমা দেওয়ার পর আপনার রেফারেন্স নম্বরটি পাবেন।</p>
                <div class="idea-letter-reference">Submission reference</div>
                <p>Keep your reference and track your idea in your innovator dashboard.</p>
                <h5>What happens next</h5>
                <ol>
                    <li>The Innovation Wing reviews your idea.</li>
                    <li>Shortlisted ideas may be assessed by experts.</li>
                    <li>You may be invited to discuss your proposal.</li>
                    <li>If selected, you sign a written agreement before work starts.</li>
                </ol>
            </section>
        </div>
    </div>
</dialog>
