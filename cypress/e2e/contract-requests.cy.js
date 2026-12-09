// Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: site/plugins/contract-requests
describe('Contract requests', () => {
  beforeEach(() => {
    cy.blockAnalytics();
  });

  it('reaches the cancellation form from the footer and confirms it', () => {
    cy.visit('/');
    cy.contains('footer a', 'Cancel contracts here').click();

    cy.get('#cancel-form form').within(() => {
      cy.get('input[name="contract_request"]').click();
    });
    cy.get('#cancel-form [aria-invalid="true"]').should('have.length.at.least', 2);

    cy.get('#cancel-form form').within(() => {
      cy.get('input[name="name"]').type('Cypress Test');
      cy.get('input[name="email"]').type('cypress-cancel@example.com');
      cy.get('select[name="contract"]').select(1);
      cy.get('input[name="contract_request"]').should('have.value', 'Cancel now').click();
    });

    cy.get('#received').should('contain', 'Cancellation received').and('contain', 'cypress-cancel@example.com');
    cy.reload();
    cy.get('#received').should('not.exist');
  });

  it('reaches the withdrawal form from the footer and confirms it', () => {
    cy.visit('/');
    cy.contains('footer a', 'Withdraw from contract').click();

    cy.get('#withdraw-form form').within(() => {
      cy.get('input[name="name"]').type('Cypress Test');
      cy.get('input[name="email"]').type('cypress-withdraw@example.com');
      cy.get('select[name="contract"]').select(1);
      cy.get('input[name="contract_request"]').should('have.value', 'Confirm withdrawal').click();
    });

    cy.get('#received').should('contain', 'Withdrawal received');
  });
});
